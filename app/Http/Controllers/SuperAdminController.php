<?php

namespace App\Http\Controllers;

use App\Models\OrganizationPackage;
use App\Models\OrganizationSubscription;
use App\Models\MarketplacePackage;
use App\Models\MarketplaceSubscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $stats = [
            'total_organizations' => Tenant::count(),
            'active_organizations' => Tenant::where('status', 'active')->count(),
            'total_users' => User::count(),
            'total_packages' => OrganizationPackage::count(),
        ];

        $recentTenants = Tenant::with('activeSubscription.package', 'owner')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($tenant) {
                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'status' => $tenant->status,
                    'owner' => $tenant->owner->name ?? 'N/A',
                    'owner_email' => $tenant->owner->email ?? 'N/A',
                    'package' => $tenant->package->name ?? 'N/A',
                    'domain' => optional($tenant->domains->first())->domain,
                    'created_at' => $tenant->created_at,
                ];
            });

        return response()->json([
            'stats' => $stats,
            'recent_organizations' => $recentTenants,
        ]);
    }

    public function dashboardBlade(Request $request)
    {
        $stats = [
            'total_organizations' => Tenant::count(),
            'active_organizations' => Tenant::where('status', 'active')->count(),
            'total_users' => User::count(),
            'total_packages' => OrganizationPackage::count(),
        ];

        $recent_organizations = Tenant::with('activeSubscription.package', 'owner')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recent_organizations'));
    }

    public function organizationsIndex(Request $request)
    {
        $query = Tenant::with(['activeSubscription.package', 'owner', 'domains']);

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $organizations = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.organizations.index', compact('organizations'));
    }

    public function organizationsShow(string $id)
    {
        $organization = Tenant::with(['activeSubscription.package', 'owner', 'domains'])->find($id);

        if (!$organization) {
            abort(404, 'Organization not found.');
        }

        // Get users count and role-based users from tenant database
        $tenantData = $organization->run(function () {
            $users = \App\Models\User::with('roles')->get();
            
            $sellers = $users->filter(function ($user) {
                return $user->roles->contains('slug', 'seller');
            });
            
            $vendors = $users->filter(function ($user) {
                return $user->roles->contains('slug', 'vendor');
            });
            
            $buyers = $users->filter(function ($user) {
                return $user->roles->contains('slug', 'buyer');
            });
            
            return [
                'total' => $users->count(),
                'sellers' => $sellers->values(),
                'vendors' => $vendors->values(),
                'buyers' => $buyers->values(),
            ];
        });

        return view('admin.organizations.show', 
            compact('organization') + [
                'userCount' => $tenantData['total'],
                'sellers' => $tenantData['sellers'],
                'vendors' => $tenantData['vendors'],
                'buyers' => $tenantData['buyers'],
            ]
        );
    }

    public function allOrganizations(Request $request)
    {
        $query = Tenant::with(['activeSubscription.package', 'owner', 'domains']);

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $tenants = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json($tenants);
    }

    public function showOrganization(Request $request, string $id)
    {
        $tenant = Tenant::with(['activeSubscription.package', 'owner', 'domains'])->find($id);

        if (! $tenant) {
            return response()->json(['message' => 'Organization not found.'], 404);
        }

        $tenantUsers = $tenant->run(function () {
            return \App\Models\User::all(['id', 'name', 'email', 'is_super_admin', 'email_verified_at', 'created_at']);
        });

        return response()->json([
            'organization' => [
                'id'                   => $tenant->id,
                'name'                 => $tenant->name,
                'status'               => $tenant->status,
                'subscription_ends_at' => $tenant->subscription_ends_at, // resolved via accessor
                'package'              => $tenant->package,               // resolved via accessor
                'domains'              => $tenant->domains->pluck('domain'),
                'owner'                => [
                    'id'    => $tenant->owner->id,
                    'name'  => $tenant->owner->name,
                    'email' => $tenant->owner->email,
                ],
                'created_at' => $tenant->created_at,
            ],
            'users' => $tenantUsers,
        ]);
    }

    public function updateOrganization(Request $request, string $id)
    {
        $tenant = Tenant::find($id);

        if (! $tenant) {
            return response()->json(['message' => 'Organization not found.'], 404);
        }

        $validated = $request->validate([
            'name'   => 'sometimes|string|max:255',
            'status' => 'sometimes|in:active,inactive,suspended',
        ]);

        $tenant->update($validated);

        // Handle package / subscription updates via OrganizationSubscription
        if ($request->has('package_id')) {
            $package = OrganizationPackage::on('central')->find($request->package_id);
            if (! $package) {
                return response()->json(['message' => 'Selected package does not exist.'], 422);
            }

            OrganizationSubscription::on('central')->updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'user_id'                => $tenant->owner_id,
                    'package_id'             => $package->id,
                    'status'                 => 'active',
                    'subscription_ends_at'   => $request->subscription_ends_at ?? ((float) $package->price === 0.0 ? now()->addMonth() : now()->addYear()),
                ]
            );
        } elseif ($request->has('subscription_ends_at')) {
            OrganizationSubscription::on('central')
                ->where('tenant_id', $tenant->id)
                ->latest()
                ->first()
                ?->update(['subscription_ends_at' => $request->subscription_ends_at]);
        }

        return response()->json([
            'message' => 'Organization updated successfully.',
            'organization' => $tenant,
        ]);
    }

    public function deleteOrganization(Request $request, string $id)
    {
        $tenant = Tenant::find($id);

        if (! $tenant) {
            return response()->json(['message' => 'Organization not found.'], 404);
        }

        $tenant->delete();

        return response()->json(['message' => 'Organization deleted successfully.']);
    }

    public function usersIndex(Request $request)
    {
        $query = User::query()->where('is_super_admin', false);

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function usersShow(int $id)
    {
        $user = User::with('ownedTenants')->find($id);

        if (!$user) {
            abort(404, 'User not found.');
        }

        $combinedData = [];

        // Find all tenants where this user might have a profile
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $tenantData = $tenant->run(function () use ($user) {
                $tUser = \App\Models\User::where('email', $user->email)
                    ->with(['vendorProfile.services', 'sellerProfile.properties', 'buyerProfile', 'orders.items'])
                    ->first();

                if ($tUser) {
                    return [
                        'services' => $tUser->vendorProfile->services ?? [],
                        'properties' => $tUser->sellerProfile->properties ?? [],
                        'orders' => $tUser->orders ?? [],
                        'roles' => $tUser->getAvailableRoles()
                    ];
                }
                return null;
            });

            if ($tenantData) {
                $combinedData[$tenant->id] = [
                    'tenant_name' => $tenant->name,
                    'data' => $tenantData
                ];
            }
        }

        return view('admin.users.show', compact('user', 'combinedData'));
    }

    public function toggleUserStatus(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->is_super_admin) {
            return response()->json(['error' => 'Cannot deactivate super admin'], 403);
        }

        $newStatus = $user->toggleStatus();

        return response()->json([
            'success' => true,
            'status' => $newStatus,
            'message' => $newStatus === 'active' ? 'User activated successfully' : 'User deactivated successfully'
        ]);
    }

    public function toggleOrganizationStatus(string $id)
    {
        $organization = Tenant::findOrFail($id);

        $newStatus = $organization->toggleStatus();

        return response()->json([
            'success' => true,
            'status' => $newStatus,
            'message' => $newStatus === 'active' ? 'Organization activated successfully' : 'Organization suspended successfully'
        ]);
    }

    public function packagesIndex()
    {
        $packages = OrganizationPackage::all();
        return view('admin.packages.index', compact('packages'));
    }

    public function packagesCreate()
    {
        return view('admin.packages.create');
    }

    public function packagesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_organizations' => 'required|integer|min:1',
            'features' => 'nullable|string',
        ]);

        OrganizationPackage::create($validated);

        return redirect()->route('admin.packages.index')->with('success', 'Package created successfully.');
    }

    public function packagesEdit(int $id)
    {
        $package = OrganizationPackage::findOrFail($id);
        return view('admin.packages.edit', compact('package'));
    }

    public function packagesUpdate(Request $request, int $id)
    {
        $package = OrganizationPackage::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_organizations' => 'required|integer|min:1',
            'features' => 'nullable|string',
        ]);

        $package->update($validated);

        return redirect()->route('admin.packages.index')->with('success', 'Package updated successfully.');
    }

    public function packagesDelete(int $id)
    {
        $package = OrganizationPackage::findOrFail($id);

        // Ensure no active subscriptions reference this package
        if (OrganizationSubscription::on('central')->where('package_id', $id)->exists()) {
            return redirect()->back()->with('error', 'Cannot delete package as it is currently assigned to one or more active subscriptions.');
        }

        $package->delete();

        return redirect()->route('admin.packages.index')->with('success', 'Package deleted successfully.');
    }

    public function allPackages(Request $request)
    {
        $packages = OrganizationPackage::all();

        return response()->json($packages);
    }

    public function createPackage(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_organizations' => 'required|integer|min:1',
            'features' => 'nullable|string',
        ]);

        $package = OrganizationPackage::create($validated);

        return response()->json([
            'message' => 'Package created successfully.',
            'package' => $package,
        ], 201);
    }

    public function updatePackage(Request $request, int $id)
    {
        $package = OrganizationPackage::find($id);

        if (! $package) {
            return response()->json(['message' => 'Package not found.'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'max_organizations' => 'nullable|integer|min:1',
            'features' => 'nullable|string',
        ]);

        $package->update($validated);

        return response()->json([
            'message' => 'Package updated successfully.',
            'package' => $package,
        ]);
    }

    public function deletePackage(Request $request, int $id)
    {
        $package = OrganizationPackage::find($id);

        if (! $package) {
            return response()->json(['message' => 'Package not found.'], 404);
        }

        $package->delete();

        return response()->json(['message' => 'Package deleted successfully.']);
    }



    public function allUsers(Request $request)
    {
        $query = User::query();

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json($users);
    }

    public function impersonate(Request $request, int $userId)
    {
        $targetUser = User::find($userId);

        if (! $targetUser) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $token = $targetUser->createToken('impersonation')->plainTextToken;

        return response()->json([
            'message' => 'Impersonation token created.',
            'token' => $token,
            'user' => $targetUser,
        ]);
    }

}
