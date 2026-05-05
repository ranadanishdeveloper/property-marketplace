<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Traits\EnforceSubscriptionLimits;

class SellerController extends Controller
{
    use EnforceSubscriptionLimits;

    private function getSellerProfile($user): ?SellerProfile
    {
        if (! $user) {
            return null;
        }

        return SellerProfile::where('user_id', $user->id)->first();
    }

    private function getAuthenticatedUser(Request $request)
    {
        return $request->user() ?: auth()->guard('web')->user();
    }

    private function redirectToSellerLogin(Request $request): RedirectResponse
    {
        $tenant = (string) $request->route('tenant');

        return redirect()->to("/{$tenant}/login/user?role=seller");
    }

    private function propertyRules(bool $includeStatus = false): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'location' => 'required|string|max:255',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'area' => 'nullable|numeric|min:0',
            'property_type' => 'nullable|string|max:100',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        if ($includeStatus) {
            $rules['status'] = 'nullable|in:active,inactive,sold';
        }

        return $rules;
    }

    private function findSellerProperty(SellerProfile $seller, $id): ?Property
    {
        return Property::with('images')
            ->where('id', $id)
            ->where('seller_id', $seller->id)
            ->first();
    }

    private function attachUploadedImages(Request $request, Property $property): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasImages = $property->images()->exists();

        foreach ($request->file('images') as $index => $image) {
            $path = $image->store('properties', 'public');

            PropertyImage::create([
                'property_id' => $property->id,
                'image_path' => $path,
                'is_primary' => ! $hasImages && $index === 0,
            ]);
        }
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found. Please contact your organization admin.');

        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $type = $request->query('type');

        $propertiesQuery = Property::with('images')
            ->where('seller_id', $seller->id)
            ->latest();

        if ($search !== '') {
            $propertiesQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $propertiesQuery->where('status', $status);
        }

        if ($type) {
            $propertiesQuery->where('property_type', $type);
        }

        $properties = $propertiesQuery->get();
        $allProperties = Property::where('seller_id', $seller->id)->get();
        $editingProperty = $request->filled('edit')
            ? $this->findSellerProperty($seller, $request->query('edit'))
            : null;

        $typeOptions = Property::where('seller_id', $seller->id)
            ->whereNotNull('property_type')
            ->distinct()
            ->orderBy('property_type')
            ->pluck('property_type')
            ->filter()
            ->values();

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        $activeSub = $user->activeMarketplaceSubscription($tenantId, 'seller');
        $usage = [
            'used' => $allProperties->count(),
            'total' => $activeSub && $activeSub->package ? $activeSub->package->max_properties : 0,
            'remaining' => \App\Helpers\SubscriptionHelper::getPropertyLimit($user, 'seller', $tenantId),
        ];

        return view('seller.dashboard', [
            'seller' => $seller->loadMissing('user'),
            'user' => $user,
            'tenantId' => $tenantId,
            'hasVendorRole' => (bool) $user->vendorProfile,
            'hasMultipleRoles' => $user->hasMultipleRoles(),
            'properties' => $properties,
            'editingProperty' => $editingProperty,
            'typeOptions' => $typeOptions,
            'stats' => [
                'total' => $allProperties->count(),
                'active' => $allProperties->where('status', 'active')->count(),
                'types' => $allProperties->pluck('property_type')->filter()->unique()->count(),
                'average_price' => $allProperties->count() > 0 ? (float) $allProperties->avg('price') : 0,
            ],
            'usage' => $usage,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'type' => $type,
            ],
            'activeSubscription' => $activeSub,
            'isFree' => !$activeSub || ($activeSub->package && $activeSub->package->price == 0),
        ]);
    }

    public function index(Request $request)
    {
        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json([
                'message' => 'Seller profile not found. Please contact your organization admin.',
                'code' => 'NO_SELLER_PROFILE',
            ], 404);
        }

        $properties = Property::with('images')
            ->where('seller_id', $seller->id)
            ->latest()
            ->get();

        return response()->json($properties);
    }

    public function store(Request $request)
    {
        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->checkPropertyLimit($tenantId)) {
            return $limitError;
        }

        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json(['message' => 'Seller profile not found.'], 404);
        }

        $validated = $request->validate($this->propertyRules());

        DB::beginTransaction();

        try {
            $property = Property::create([
                'seller_id' => $seller->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'location' => $validated['location'],
                'bedrooms' => $validated['bedrooms'] ?? null,
                'bathrooms' => $validated['bathrooms'] ?? null,
                'area' => $validated['area'] ?? null,
                'property_type' => $validated['property_type'] ?? null,
                'status' => 'active',
            ]);

            $this->attachUploadedImages($request, $property);

            DB::commit();

            return response()->json($property->load('images'), 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to create property.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json(['message' => 'Seller profile not found.'], 404);
        }

        $property = $this->findSellerProperty($seller, $id);
        if (! $property) {
            return response()->json(['message' => 'Property not found.'], 404);
        }

        $validated = $request->validate($this->propertyRules(true));

        $property->update($validated);
        $this->attachUploadedImages($request, $property);

        return response()->json($property->load('images'));
    }

    public function destroy(Request $request, $id)
    {
        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json(['message' => 'Seller profile not found.'], 404);
        }

        $property = Property::where('id', $id)->where('seller_id', $seller->id)->first();
        if (! $property) {
            return response()->json(['message' => 'Property not found.'], 404);
        }

        $property->delete();

        return response()->json(['message' => 'Property deleted successfully.']);
    }

    public function storeFromDashboard(Request $request): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $validated = $request->validate($this->propertyRules(true));

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->validatePropertyLimit($tenantId)) {
            return $limitError;
        }

        DB::transaction(function () use ($seller, $validated, $request) {
            $property = Property::create([
                'seller_id' => $seller->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'location' => $validated['location'],
                'bedrooms' => $validated['bedrooms'] ?? null,
                'bathrooms' => $validated['bathrooms'] ?? null,
                'area' => $validated['area'] ?? null,
                'property_type' => $validated['property_type'] ?? null,
                'status' => $validated['status'] ?? 'active',
            ]);

            $this->attachUploadedImages($request, $property);
        });

        return redirect()
            ->route('seller.dashboard', ['tenant' => $request->route('tenant')])
            ->with('status', 'Property created successfully.');
    }

    public function updateFromDashboard(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $property = $this->findSellerProperty($seller, $id);
        abort_if(! $property, 404, 'Property not found.');

        $validated = $request->validate($this->propertyRules(true));

        $property->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'location' => $validated['location'],
            'bedrooms' => $validated['bedrooms'] ?? null,
            'bathrooms' => $validated['bathrooms'] ?? null,
            'area' => $validated['area'] ?? null,
            'property_type' => $validated['property_type'] ?? null,
            'status' => $validated['status'] ?? $property->status,
        ]);

        $this->attachUploadedImages($request, $property);

        return redirect()
            ->route('seller.dashboard', ['tenant' => $tenant])
            ->with('status', 'Property updated successfully.');
    }

    public function destroyFromDashboard(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $property = $this->findSellerProperty($seller, $id);
        abort_if(! $property, 404, 'Property not found.');

        $property->delete();

        return redirect()
            ->route('seller.dashboard', ['tenant' => $tenant])
            ->with('status', 'Property deleted successfully.');
    }

    public function addProperty(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $tenantId = (string) $request->route('tenant');

        return view('seller.add-property', [
            'tenant' => $tenantId,
            'tenantId' => $tenantId,
            'tenantLabel' => tenant('name') ?? $tenantId,
            'seller' => $seller,
        ]);
    }

    public function storeProperty(Request $request): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $validated = $request->validate($this->propertyRules(true));

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        if ($limitError = $this->validatePropertyLimit($tenantId)) {
            return $limitError;
        }

        $property = Property::create([
            'seller_id' => $seller->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'location' => $validated['location'],
            'bedrooms' => $validated['bedrooms'] ?? null,
            'bathrooms' => $validated['bathrooms'] ?? null,
            'area' => $validated['area'] ?? null,
            'property_type' => $validated['property_type'] ?? null,
            'status' => $validated['status'] ?? 'active',
        ]);

        $this->attachUploadedImages($request, $property);

        return redirect()
            ->route('seller.my-listings', ['tenant' => $request->route('tenant')])
            ->with('status', 'Property created successfully!');
    }

    public function myListings(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $tenantId = (string) $request->route('tenant');

        // Build query with filters
        $query = Property::with('images')->where('seller_id', $seller->id);

        $filters = [
            'q' => $request->input('q', ''),
            'status' => $request->input('status', ''),
            'type' => $request->input('type', ''),
        ];

        if ($filters['q']) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', '%' . $filters['q'] . '%')
                  ->orWhere('description', 'like', '%' . $filters['q'] . '%')
                  ->orWhere('location', 'like', '%' . $filters['q'] . '%');
            });
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        }

        if ($filters['type']) {
            $query->where('property_type', $filters['type']);
        }

        $properties = $query->get();

        // Calculate stats
        $stats = [
            'total' => Property::where('seller_id', $seller->id)->count(),
            'active' => Property::where('seller_id', $seller->id)
                ->where('status', 'active')
                ->count(),
            'average_price' => Property::where('seller_id', $seller->id)
                ->avg('price') ?? 0,
        ];

        return view('seller.my-listings', [
            'tenant' => $tenantId,
            'tenantId' => $tenantId,
            'tenantLabel' => tenant('name') ?? $tenantId,
            'seller' => $seller,
            'properties' => $properties,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function editProperty(Request $request, string $tenant, $id): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $tenantId = (string) $tenant;

        $property = $this->findSellerProperty($seller, $id);
        abort_if(! $property, 404, 'Property not found.');

        return view('seller.edit-property', [
            'tenant' => $tenantId,
            'tenantId' => $tenantId,
            'tenantLabel' => tenant('name') ?? $tenantId,
            'seller' => $seller,
            'property' => $property,
        ]);
    }

    public function updateProperty(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $property = $this->findSellerProperty($seller, $id);
        abort_if(! $property, 404, 'Property not found.');

        $validated = $request->validate($this->propertyRules(true));

        $property->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'location' => $validated['location'],
            'bedrooms' => $validated['bedrooms'] ?? null,
            'bathrooms' => $validated['bathrooms'] ?? null,
            'area' => $validated['area'] ?? null,
            'property_type' => $validated['property_type'] ?? null,
            'status' => $validated['status'] ?? $property->status,
        ]);

        $this->attachUploadedImages($request, $property);

        return redirect()
            ->route('seller.my-listings', ['tenant' => $tenant])
            ->with('status', 'Property updated successfully!');
    }

    public function destroyProperty(Request $request, string $tenant, $id): RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToSellerLogin($request);
        }

        abort_unless($user->hasPermission('manage_properties'), 403);

        $seller = $this->getSellerProfile($user);
        abort_if(! $seller, 404, 'Seller profile not found.');

        $property = $this->findSellerProperty($seller, $id);
        abort_if(! $property, 404, 'Property not found.');

        $property->delete();

        return redirect()
            ->route('seller.my-listings', ['tenant' => $tenant])
            ->with('status', 'Property deleted successfully!');
    }

    public function profile(Request $request)
    {
        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json(['message' => 'Seller profile not found.'], 404);
        }

        return response()->json($seller);
    }

    public function updateProfile(Request $request)
    {
        $seller = $this->getSellerProfile($request->user());
        if (! $seller) {
            return response()->json(['message' => 'Seller profile not found.'], 404);
        }

        $validated = $request->validate([
            'company_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        $seller->update($validated);

        return response()->json($seller);
    }

    public function subscription(Request $request, string $tenant)
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) return $this->redirectToSellerLogin($request);

        $packages = \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'seller')
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $activeSub = $user->activeMarketplaceSubscription($tenant, 'seller');

        $currentPackage = $activeSub ? $activeSub->package : \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'seller')
            ->where('is_active', true)
            ->where('price', 0)
            ->first();

        $token = $user->createCentralAccessToken('seller-upgrade-'.time())->plainTextToken;

        $seller = $user->sellerProfile;
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        return view('marketplace.subscription', [
            'role' => 'seller',
            'roleLabel' => 'Seller',
            'roleSummary' => 'Manage your selling plan, listing capacity, and recurring monthly billing.',
            'profileInitials' => \Illuminate\Support\Str::of($seller->company_name ?: $seller->user->name)
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                ->implode('') ?: 'SD',
            'profileName' => $seller->user->name,
            'profileSubtitle' => 'Seller Subscription',
            'sidebarView' => 'seller.partials.sidebar',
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
