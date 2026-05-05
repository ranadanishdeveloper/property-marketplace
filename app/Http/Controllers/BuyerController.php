<?php

namespace App\Http\Controllers;

use App\Models\BuyerProfile;
use App\Models\Order;
use App\Models\Property;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuyerController extends Controller
{
    private function getBuyerProfile($user): ?BuyerProfile
    {
        if (! $user) {
            return null;
        }

        return BuyerProfile::where('user_id', $user->id)->first();
    }

    private function getAuthenticatedUser(Request $request)
    {
        return $request->user() ?: auth()->guard('web')->user();
    }

    private function redirectToBuyerLogin(Request $request): RedirectResponse
    {
        $tenant = (string) $request->route('tenant');

        return redirect()->to("/{$tenant}/login/user?role=buyer");
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToBuyerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties') || $user->hasPermission('view_services'), 403);

        $buyer = $this->getBuyerProfile($user);

        // Auto-create profile for buyers who pre-date the buyer_profiles table.
        if (! $buyer) {
            $buyer = BuyerProfile::create([
                'user_id' => $user->id,
                'status'  => 'active',
            ]);
        }

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');

        $search = trim((string) $request->query('q', ''));
        $propertyType = $request->query('type');
        $categoryId = $request->query('category');

        $propertiesQuery = Property::with(['images', 'seller.user'])
            ->where('status', 'active')
            ->latest();

        $servicesQuery = Service::with(['category', 'vendor.user'])
            ->where('status', 'active')
            ->latest();

        if ($search !== '') {
            $propertiesQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });

            $servicesQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($propertyType) {
            $propertiesQuery->where('property_type', $propertyType);
        }

        if ($categoryId) {
            $servicesQuery->where('category_id', $categoryId);
        }

        $maxProperties = \App\Helpers\SubscriptionHelper::getMaxViewableItems($user, 'properties', $tenantId);
        $maxServices = \App\Helpers\SubscriptionHelper::getMaxViewableItems($user, 'services', $tenantId);

        $activeSub = $user->activeMarketplaceSubscription($tenantId, 'buyer');
        $usage = [
            'max_properties' => $activeSub && $activeSub->package ? $activeSub->package->max_properties : 0,
            'max_services' => $activeSub && $activeSub->package ? $activeSub->package->max_services : 0,
        ];

        $properties = $propertiesQuery->take($maxProperties ?? 6)->get();
        $services   = $servicesQuery->take($maxServices ?? 6)->get();
        $orders     = Order::with('items.item')
            ->where('buyer_id', $user->id)
            ->latest()
            ->take(8)
            ->get();

        return view('buyer.dashboard', [
            'buyer'         => $buyer,
            'user'          => $user,
            'tenantId'      => $tenantId,
            'properties'    => $properties,
            'services'      => $services,
            'orders'        => $orders,
            'propertyTypes' => Property::where('status', 'active')
                ->whereNotNull('property_type')
                ->distinct()
                ->orderBy('property_type')
                ->pluck('property_type')
                ->filter()
                ->values(),
            'categories'    => ServiceCategory::orderBy('name')->get(),
            'stats'         => [
                'properties' => Property::where('status', 'active')->count(),
                'services'   => Service::where('status', 'active')->count(),
                'orders'     => Order::where('buyer_id', $user->id)->count(),
                'spent'      => (float) Order::where('buyer_id', $user->id)->sum('total_amount'),
            ],
            'usage'         => $usage,
            'filters' => [
                'q'        => $search,
                'type'     => $propertyType,
                'category' => $categoryId,
            ],
            'activeSubscription' => $activeSub,
            'isFree' => !$activeSub || ($activeSub->package && $activeSub->package->price == 0),
        ]);
    }

    public function properties(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToBuyerLogin($request);
        }

        abort_unless($user->hasPermission('view_properties'), 403);

        $buyer = $this->getBuyerProfile($user);
        if (! $buyer) {
            $buyer = BuyerProfile::create(['user_id' => $user->id, 'status' => 'active']);
        }

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('type');

        $query = Property::with(['images', 'seller.user'])
            ->where('status', 'active');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($type) {
            $query->where('property_type', $type);
        }

        $maxViewable = \App\Helpers\SubscriptionHelper::getMaxViewableItems($user, 'properties', $tenantId);
        if ($maxViewable) {
            $query->take($maxViewable);
        }

        $properties = $query->latest()->paginate(12);

        $propertyTypes = Property::where('status', 'active')
            ->whereNotNull('property_type')
            ->distinct()
            ->orderBy('property_type')
            ->pluck('property_type')
            ->filter()
            ->values();

        return view('buyer.properties', [
            'buyer' => $buyer,
            'user' => $user,
            'tenantId' => $tenantId,
            'properties' => $properties,
            'propertyTypes' => $propertyTypes,
            'filters' => ['q' => $search, 'type' => $type],
        ]);
    }

    public function services(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToBuyerLogin($request);
        }

        abort_unless($user->hasPermission('view_services'), 403);

        $buyer = $this->getBuyerProfile($user);
        if (! $buyer) {
            $buyer = BuyerProfile::create(['user_id' => $user->id, 'status' => 'active']);
        }

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category');

        $query = Service::with(['category', 'vendor.user'])
            ->where('status', 'active');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $maxViewable = \App\Helpers\SubscriptionHelper::getMaxViewableItems($user, 'services', $tenantId);
        if ($maxViewable) {
            $query->take($maxViewable);
        }

        $services = $query->latest()->paginate(12);

        return view('buyer.services', [
            'buyer' => $buyer,
            'user' => $user,
            'tenantId' => $tenantId,
            'services' => $services,
            'categories' => ServiceCategory::orderBy('name')->get(),
            'filters' => ['q' => $search, 'category' => $categoryId],
        ]);
    }

    public function orders(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) {
            return $this->redirectToBuyerLogin($request);
        }

        $buyer = $this->getBuyerProfile($user);
        if (! $buyer) {
            $buyer = BuyerProfile::create(['user_id' => $user->id, 'status' => 'active']);
        }

        $tenantId = (string) ($request->route('tenant') ?? tenant('id') ?? '');
        $orders = Order::with('items.item')
            ->where('buyer_id', $user->id)
            ->latest()
            ->paginate(15);

        return view('buyer.orders', [
            'buyer' => $buyer,
            'user' => $user,
            'tenantId' => $tenantId,
            'orders' => $orders,
        ]);
    }

    // ─── API endpoints ────────────────────────────────────────────

    public function getProperties(Request $request)
    {
        $query = Property::with('images')->where('status', 'active');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('property_type', $request->input('type'));
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->input('location')}%");
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->input('max_price'));
        }

        return response()->json($query->latest()->get());
    }

    public function getServices(Request $request)
    {
        $query = Service::with('category')->where('status', 'active');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->input('max_price'));
        }

        return response()->json($query->latest()->get());
    }

    public function myOrders(Request $request)
    {
        $orders = Order::where('buyer_id', $request->user()->id)
            ->with('items')
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function subscription(Request $request, string $tenant)
    {
        $user = $this->getAuthenticatedUser($request);
        if (! $user) return $this->redirectToBuyerLogin($request);

        $packages = \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'buyer')
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $activeSub = $user->activeMarketplaceSubscription($tenant, 'buyer');

        $currentPackage = $activeSub ? $activeSub->package : \App\Models\MarketplacePackage::on('central')
            ->where('tenant_id', $tenant)
            ->where('role', 'buyer')
            ->where('is_active', true)
            ->where('price', 0)
            ->first();

        $token = $user->createCentralAccessToken('buyer-upgrade-'.time())->plainTextToken;

        return view('marketplace.subscription', [
            'role' => 'buyer',
            'roleLabel' => 'Buyer',
            'roleSummary' => 'Manage your buyer membership, access limits, and recurring monthly billing.',
            'profileInitials' => \Illuminate\Support\Str::of($user->name)
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                ->implode('') ?: 'BD',
            'profileName' => $user->name,
            'profileSubtitle' => 'Buyer Subscription',
            'sidebarView' => 'buyer.partials.sidebar',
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
