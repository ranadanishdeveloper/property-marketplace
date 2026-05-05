<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\VendorProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use App\Traits\EnforceSubscriptionLimits;

class VendorController extends Controller
{
    use EnforceSubscriptionLimits;

    private function getVendorProfile($user): ?VendorProfile
    {
        if (! $user) {
            return null;
        }

        return VendorProfile::where('user_id', $user->id)->first();
    }

    private function getAuthenticatedUser(Request $request)
    {
        return $request->user() ?: auth()->guard('web')->user();
    }

    private function redirectToVendorLogin(Request $request): RedirectResponse
    {
        $tenant = (string) $request->route('tenant');

        return redirect()->to("/{$tenant}/login/user?role=vendor");
    }

    private function serviceRules(bool $includeStatus = false): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:service_categories,id',
            'location' => 'nullable|string|max:255',
            'video_url' => 'nullable|url|max:500',
        ];

        if ($includeStatus) {
            $rules['status'] = 'nullable|in:active,inactive';
        }

        return $rules;
    }

    private function findVendorService(VendorProfile $vendor, $id): ?Service
    {
        return Service::with('category')
            ->where('id', $id)
            ->where('vendor_id', $vendor->id)
            ->first();
    }

    private function vendorCategories()
    {
        return ServiceCategory::orderBy('name')->get();
    }

    private function vendorStats(VendorProfile $vendor): array
    {
        $allServices = Service::where('vendor_id', $vendor->id)->get();

        return [
            'total' => $allServices->count(),
            'active' => $allServices->where('status', 'active')->count(),
            'categories' => $allServices->pluck('category_id')->filter()->unique()->count(),
            'average_price' => $allServices->count() > 0 ? (float) $allServices->avg('price') : 0,
        ];
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('view_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found. Please contact your organization admin.');

        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $category = $request->query('category');

        $servicesQuery = Service::with('category')
            ->where('vendor_id', $vendor->id)
            ->latest();

        if ($search !== '') {
            $servicesQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $servicesQuery->where('status', $status);
        }

        if ($category) {
            $servicesQuery->where('category_id', $category);
        }

        $services = $servicesQuery->get();
        $editingService = $request->filled('edit')
            ? $this->findVendorService($vendor, $request->query('edit'))
            : null;
        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        $categories = $this->vendorCategories();
        $stats = $this->vendorStats($vendor);
        $screen = (string) $request->query('screen', 'overview');

        if ($editingService) {
            return view('vendor.edit-service', [
                'tenant' => $tenantId,
                'tenantId' => $tenantId,
                'tenantLabel' => tenant('name') ?? $tenantId,
                'vendor' => $vendor->loadMissing('user'),
                'service' => $editingService,
                'categories' => $categories,
            ]);
        }

        if ($screen === 'add') {
            return view('vendor.add-service', [
                'tenant' => $tenantId,
                'tenantId' => $tenantId,
                'tenantLabel' => tenant('name') ?? $tenantId,
                'vendor' => $vendor->loadMissing('user'),
                'categories' => $categories,
            ]);
        }

        if ($screen === 'list') {
            return view('vendor.my-services', [
                'tenant' => $tenantId,
                'tenantId' => $tenantId,
                'tenantLabel' => tenant('name') ?? $tenantId,
                'vendor' => $vendor->loadMissing('user'),
                'services' => $services,
                'filters' => [
                    'q' => $search,
                    'status' => $status,
                    'category' => $category,
                ],
                'stats' => $stats,
                'categories' => $categories,
            ]);
        }

        $activeSub = $user->activeMarketplaceSubscription($tenantId, 'vendor');
        $usage = [
            'used' => $stats['total'],
            'total' => $activeSub && $activeSub->package ? $activeSub->package->max_services : 0,
            'remaining' => \App\Helpers\SubscriptionHelper::getServiceLimit($user, 'vendor', $tenantId),
        ];

        return view('vendor.dashboard', [
            'vendor' => $vendor->loadMissing('user'),
            'user' => $user,
            'tenantId' => $tenantId,
            'hasSellerRole' => (bool) $user->sellerProfile,
            'hasMultipleRoles' => $user->hasMultipleRoles(),
            'services' => $services,
            'editingService' => $editingService,
            'categories' => $categories,
            'stats' => $stats,
            'usage' => $usage,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'category' => $category,
            ],
            'activeSubscription' => $activeSub,
            'isFree' => !$activeSub || ($activeSub->package && $activeSub->package->price == 0),
        ]);
    }

    public function index(Request $request)
    {
        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        $services = Service::where('vendor_id', $vendor->id)
            ->with('category')
            ->latest()
            ->get();

        return response()->json($services);
    }

    public function store(Request $request)
    {
        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->checkServiceLimit($tenantId)) {
            return $limitError;
        }

        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        $validated = $request->validate($this->serviceRules());

        $service = Service::create([
            'vendor_id' => $vendor->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'location' => $validated['location'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'status' => 'active',
        ]);

        return response()->json($service->load('category'), 201);
    }

    public function update(Request $request, $id)
    {
        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        $service = Service::where('id', $id)->where('vendor_id', $vendor->id)->first();
        if (! $service) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        $validated = $request->validate($this->serviceRules(true));

        $service->update($validated);

        return response()->json($service->load('category'));
    }

    public function destroy(Request $request, $id)
    {
        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        $service = Service::where('id', $id)->where('vendor_id', $vendor->id)->first();
        if (! $service) {
            return response()->json(['message' => 'Service not found.'], 404);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted successfully.']);
    }

    public function storeFromDashboard(Request $request): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $validated = $request->validate($this->serviceRules(true));

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->validateServiceLimit($tenantId)) {
            return $limitError;
        }

        Service::create([
            'vendor_id' => $vendor->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'location' => $validated['location'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $request->route('tenant'), 'screen' => 'list'])
            ->with('status', 'Service created successfully.');
    }

    public function addService(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $tenantId = (string) $request->route('tenant');

        return view('vendor.add-service', [
            'tenant' => $tenantId,
            'tenantId' => $tenantId,
            'tenantLabel' => tenant('name') ?? $tenantId,
            'vendor' => $vendor->loadMissing('user'),
            'categories' => $this->vendorCategories(),
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $validated = $request->validate($this->serviceRules(true));

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->validateServiceLimit($tenantId)) {
            return $limitError;
        }

        Service::create([
            'vendor_id' => $vendor->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'location' => $validated['location'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $request->route('tenant'), 'screen' => 'list'])
            ->with('status', 'Service created successfully.');
    }

    public function myServices(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('view_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $tenantId = (string) $request->route('tenant');

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => $request->query('status'),
            'category' => $request->query('category'),
        ];

        $query = Service::with('category')
            ->where('vendor_id', $vendor->id)
            ->latest();

        if ($filters['q']) {
            $query->where(function ($innerQuery) use ($filters) {
                $innerQuery->where('title', 'like', '%' . $filters['q'] . '%')
                    ->orWhere('location', 'like', '%' . $filters['q'] . '%')
                    ->orWhere('description', 'like', '%' . $filters['q'] . '%');
            });
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['category']) {
            $query->where('category_id', $filters['category']);
        }

        return view('vendor.my-services', [
            'tenant' => $tenantId,
            'tenantId' => $tenantId,
            'tenantLabel' => tenant('name') ?? $tenantId,
            'vendor' => $vendor->loadMissing('user'),
            'services' => $query->get(),
            'filters' => $filters,
            'stats' => $this->vendorStats($vendor),
            'categories' => $this->vendorCategories(),
        ]);
    }

    public function editService(Request $request, string $tenant, $id): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('view_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $service = $this->findVendorService($vendor, $id);
        abort_if(! $service, 404, 'Service not found.');

        return view('vendor.edit-service', [
            'tenant' => $tenant,
            'tenantId' => $tenant,
            'tenantLabel' => tenant('name') ?? $tenant,
            'vendor' => $vendor->loadMissing('user'),
            'service' => $service,
            'categories' => $this->vendorCategories(),
        ]);
    }

    public function updateService(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $service = $this->findVendorService($vendor, $id);
        abort_if(! $service, 404, 'Service not found.');

        $validated = $request->validate($this->serviceRules(true));

        $service->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'location' => $validated['location'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? $service->status,
        ]);

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $tenant, 'screen' => 'list'])
            ->with('status', 'Service updated successfully.');
    }

    public function destroyService(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $service = $this->findVendorService($vendor, $id);
        abort_if(! $service, 404, 'Service not found.');

        $service->delete();

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $tenant, 'screen' => 'list'])
            ->with('status', 'Service deleted successfully.');
    }

    public function updateFromDashboard(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $service = $this->findVendorService($vendor, $id);
        abort_if(! $service, 404, 'Service not found.');

        $validated = $request->validate($this->serviceRules(true));

        $service->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'category_id' => $validated['category_id'],
            'location' => $validated['location'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'status' => $validated['status'] ?? $service->status,
        ]);

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $tenant, 'screen' => 'list'])
            ->with('status', 'Service updated successfully.');
    }

    public function destroyFromDashboard(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToVendorLogin($request);
        }

        abort_unless($user->hasPermission('manage_services'), 403);

        $vendor = $this->getVendorProfile($user);
        abort_if(! $vendor, 404, 'Vendor profile not found.');

        $service = $this->findVendorService($vendor, $id);
        abort_if(! $service, 404, 'Service not found.');

        $service->delete();

        return redirect()
            ->route('vendor.dashboard', ['tenant' => $tenant, 'screen' => 'list'])
            ->with('status', 'Service deleted successfully.');
    }

    public function categories()
    {
        return response()->json(ServiceCategory::all());
    }

    public function profile(Request $request)
    {
        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        return response()->json($vendor);
    }

    public function updateProfile(Request $request)
    {
        $vendor = $this->getVendorProfile($request->user());
        if (! $vendor) {
            return response()->json(['message' => 'Vendor profile not found.'], 404);
        }

        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        $vendor->update($validated);

        return response()->json($vendor);
    }

    public function subscription(Request $request, string $tenant)
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) return $this->redirectToVendorLogin($request);

        $packages = \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'vendor')
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $activeSub = $user->activeMarketplaceSubscription($tenant, 'vendor');

        $currentPackage = $activeSub ? $activeSub->package : \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'vendor')
            ->where('is_active', true)
            ->where('price', 0)
            ->first();

        $token = $user->createCentralAccessToken('vendor-upgrade-'.time())->plainTextToken;

        $vendor = $user->vendorProfile;
        if (!$vendor) {
            abort(403, 'Vendor profile not found.');
        }

        return view('marketplace.subscription', [
            'role' => 'vendor',
            'roleLabel' => 'Vendor',
            'roleSummary' => 'Manage your service plan, visibility limits, and recurring monthly billing.',
            'profileInitials' => \Illuminate\Support\Str::of($vendor->company_name ?: $vendor->user->name)
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                ->implode('') ?: 'VD',
            'profileName' => $vendor->user->name,
            'profileSubtitle' => 'Vendor Subscription',
            'sidebarView' => 'vendor.partials.sidebar',
            'tenant' => tenant(),
            'tenantModel' => tenant(),
            'tenantId' => $tenant,
            'packages' => $packages,
            'currentPackage' => $currentPackage,
            'activeSubscription' => $activeSub,
            'apiToken' => $token,
        ]);
    }
}
