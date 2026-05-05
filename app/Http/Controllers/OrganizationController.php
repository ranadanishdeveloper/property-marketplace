<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrganizationBillingHistory;
use App\Models\OrganizationPackage;
use App\Models\OrganizationSubscription;
use App\Models\Property;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    // ──────────────────────────────────────────────────────────────
    // GET /api/organizations
    // Central: list all tenants owned by the authenticated user
    // Super-admin sees all tenants
    // ──────────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $query = Tenant::with(['domains', 'activeSubscription.package']);

        if (! $user->is_super_admin) {
            $query->where('owner_id', $user->id);
        }

        $tenants = $query->get()->map(function ($tenant) {
            $sub = $tenant->activeSubscription;

            return [
                'id'                   => $tenant->id,
                'name'                 => $tenant->name,
                'status'               => $tenant->status,
                'subscription_ends_at' => $sub ? $sub->subscription_ends_at : null,
                'package'              => $sub ? $sub->package : null,
                'domain'               => optional($tenant->domains->first())->domain,
            ];
        });

        return response()->json($tenants);
    }

    // ──────────────────────────────────────────────────────────────
    // POST /api/organizations
    // Central: create a new tenant organisation for the logged-in user
    // ──────────────────────────────────────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'org_name' => 'required|string|max:255',
            'package_id' => 'required|numeric',
        ]);

        // Verify package exists in central database
        $package = OrganizationPackage::on('central')->find($validated['package_id']);
        if (! $package) {
            return response()->json([
                'message' => 'Selected package does not exist.',
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();

        $currentCount = Tenant::where('owner_id', $user->id)->count();
        $maxAllowed   = $user->max_organizations;

        if ($currentCount >= $maxAllowed) {
            return response()->json([
                'message' => "You have reached your current plan limit ($maxAllowed organizations). Please upgrade your plan to add more.",
            ], 422);
        }

        // Only 1 free org per user
        if ((float) $package->price === 0.0) {
            $hasFree = Tenant::where('owner_id', $user->id)->exists();

            if ($hasFree) {
                return response()->json([
                    'message' => 'You already have a free organisation. Please choose a paid package.',
                ], 422);
            }
        }

        $slug = Str::slug($validated['org_name']);
        if (Tenant::where('id', $slug)->exists()) {
            $slug = $slug.'-'.Str::random(4);
        }

        try {
            // Creating a Tenant automatically:
            //  1. Creates a new MySQL database (prefixed with "tenant")
            //  2. Runs all tenant migrations
            //  3. Seeds the tenant database (ServiceCategorySeeder)
            $tenant = Tenant::create([
                'id'       => $slug,
                'name'     => $validated['org_name'],
                'owner_id' => $user->id,
                'status'   => 'active',
            ]);

            $domain = $slug.'.localhost';
            $tenant->domains()->create(['domain' => $domain]);

            // Record the subscription in the central organization_subscriptions table
            OrganizationSubscription::on('central')->create([
                'tenant_id'              => $tenant->id,
                'user_id'                => $user->id,
                'package_id'             => $package->id,
                'status'                 => 'active',
                'subscription_starts_at' => Carbon::now(),
                'subscription_ends_at'   => Carbon::now()->addMonth(),
                'payment_method'         => (float) $package->price === 0.0 ? 'free' : 'stripe',
                'currency'               => 'AED',
            ]);

            // Mirror the owner inside the new tenant database with owner role
            $hashedPassword = $user->getAttributes()['password'];
            $tenant->run(function () use ($user, $hashedPassword) {
                $tenantUser = User::updateOrCreate(
                    ['email' => $user->email],
                    [
                        'name'               => $user->name,
                        'password'           => $hashedPassword,
                        'is_super_admin'     => false,
                        'email_verified_at'  => $user->email_verified_at,
                    ]
                );

                // Assign owner role via RBAC
                $ownerRole = \DB::table('roles')->where('slug', 'owner')->first();
                if ($ownerRole) {
                    $exists = \DB::table('user_roles')
                        ->where('user_id', $tenantUser->id)
                        ->where('role_id', $ownerRole->id)
                        ->exists();
                    
                    if (!$exists) {
                        \DB::table('user_roles')->insert([
                            'user_id' => $tenantUser->id,
                            'role_id' => $ownerRole->id,
                            'created_at' => \Carbon\Carbon::now(),
                            'updated_at' => \Carbon\Carbon::now(),
                        ]);
                    }
                }
            });

            return response()->json([
                'message'      => 'Organisation created successfully!',
                'organisation' => [
                    'id'     => $tenant->id,
                    'name'   => $tenant->name,
                    'status' => $tenant->status,
                ],
                'domain' => $domain,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create organisation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // ──────────────────────────────────────────────────────────────
    // DELETE /api/organizations/{id}
    // Central: delete a tenant (drops its database)
    // ──────────────────────────────────────────────────────────────
    public function destroy(Request $request, string $id)
    {
        /** @var User $user */
        $user = $request->user();
        $tenant = Tenant::find($id);

        if (! $tenant) {
            return response()->json(['message' => 'Organisation not found.'], 404);
        }

        if (! $user->is_super_admin && $tenant->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $tenant->delete(); // Triggers DeleteDatabase job automatically

        return response()->json(['message' => 'Organisation deleted successfully.']);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /api/organizations/{id}/users
    // Central: list all users inside a tenant's database
    // ──────────────────────────────────────────────────────────────
    public function users(Request $request, string $id)
    {
        /** @var User $user */
        $user = $request->user();
        $tenant = Tenant::find($id);

        if (! $tenant) {
            return response()->json(['message' => 'Organisation not found.'], 404);
        }

        if (! $user->is_super_admin && $tenant->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $tenantUsers = $tenant->run(function () {
            return User::all(['id', 'name', 'email', 'is_super_admin', 'email_verified_at', 'created_at']);
        });

        return response()->json($tenantUsers);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /org/dashboard
    // ──────────────────────────────────────────────────────────────
    public function dashboard(Request $request, string $tenant)
    {
        /** @var User $user */
        $user = $request->user();

        $tenantModel = tenant();

        if (! $tenantModel || $tenantModel->id !== $tenant) {
            return redirect()->to('/')->with('error', 'Organization context mismatch.');
        }

        $userOrganizations = Tenant::where('owner_id', $user->id)->get(['id', 'name']);

        $data = [
            'vendors_count' => User::whereHas('roles', fn ($q) => $q->where('slug', 'vendor'))->count(),
            'sellers_count' => User::whereHas('roles', fn ($q) => $q->where('slug', 'seller'))->count(),
            'listings_count' => Property::count() + Service::count(),
            'transactions_count' => Order::count(),
            'recent_listings' => collect([])
                ->concat(Property::latest()->take(5)->get()->map(fn ($p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'type' => 'Property',
                    'status' => $p->status,
                    'date' => $p->created_at->format('Y-m-d'),
                ]))
                ->concat(Service::latest()->take(5)->get()->map(fn ($s) => [
                    'id' => $s->id,
                    'title' => $s->name,
                    'type' => 'Service',
                    'status' => $s->status,
                    'date' => $s->created_at->format('Y-m-d'),
                ]))
                ->sortByDesc('date')
                ->take(5),
        ];

        return view('org.dashboard', [
            'tenant' => $tenantModel,
            'stats' => $data,
            'organizations' => $userOrganizations,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /org/services
    // ──────────────────────────────────────────────────────────────
    public function servicesBlade(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $services = Service::with(['category', 'vendor.user'])->latest()->get();

        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.services', [
            'tenant' => $tenantModel,
            'services' => $services,
            'organizations' => $userOrganizations,
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /org/properties
    // ──────────────────────────────────────────────────────────────
    public function propertiesBlade(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $query = Property::with(['images', 'seller.user']);

        $q = $request->query('q');
        $status = $request->query('status');
        $type = $request->query('type');

        if ($q) {
            $query->where(function ($builder) use ($q) {
                $builder->where('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($type) {
            $query->where('property_type', $type);
        }

        $properties = $query->latest()->get();

        $stats = [
            'total' => Property::count(),
            'active' => Property::where('status', 'active')->count(),
            'pending' => Property::where('status', 'pending')->count(),
            'sold' => Property::where('status', 'sold')->count(),
        ];

        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.properties', [
            'tenant' => $tenantModel,
            'properties' => $properties,
            'organizations' => $userOrganizations,
            'stats' => $stats,
            'filters' => [
                'q' => $q,
                'status' => $status,
                'type' => $type,
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // GET /org/users
    // ──────────────────────────────────────────────────────────────
    public function usersBlade(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $users = User::where('is_super_admin', false)
            ->whereDoesntHave('roles', function ($query) {
                $query->where('slug', 'owner');
            })
            ->with('roles')
            ->latest()
            ->get();

        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.users', [
            'tenant' => $tenantModel,
            'users' => $users,
            'organizations' => $userOrganizations,
        ]);
    }

    public function updateServiceStatus(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $tenantModel->run(function () use ($id, $request) {
            Service::where('id', $id)->update(['status' => $request->status]);
        });

        return back()->with('success', 'Service status updated successfully.');
    }

    public function updatePropertyStatus(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $tenantModel->run(function () use ($id, $request) {
            Property::where('id', $id)->update(['status' => $request->status]);
        });

        return back()->with('success', 'Property status updated successfully.');
    }

    public function updateUserStatus(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $tenantModel->run(function () use ($id, $request) {
            $userToUpdate = User::findOrFail($id);
            if ($userToUpdate->vendorProfile) {
                $userToUpdate->vendorProfile->update(['status' => $request->status]);
            }
            if ($userToUpdate->sellerProfile) {
                $userToUpdate->sellerProfile->update(['status' => $request->status]);
            }
        });

        return back()->with('success', 'User status updated successfully.');
    }

    public function subscription(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $packages = OrganizationPackage::on('central')->where('price', '>', 0)->get();

        /** @var User $user */
        $user = $request->user();
        $token = $user->createCentralAccessToken('org-upgrade-'.time())->plainTextToken;

        $userOrganizations = Tenant::where('owner_id', $user->id)->get(['id', 'name']);

        return view('org.subscription', [
            'tenant' => $tenantModel,
            'packages' => $packages,
            'currentPackage' => $user->currentPackage,
            'apiToken' => $token,
            'organizations' => $userOrganizations,
        ]);
    }

    public function billing(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $packages = OrganizationPackage::on('central')->where('price', '>', 0)->get();

        /** @var User $user */
        $user = $request->user();

        $billingHistories = OrganizationBillingHistory::on('central')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $token = $user->createCentralAccessToken('org-billing-'.time())->plainTextToken;

        $userOrganizations = Tenant::where('owner_id', $user->id)->get(['id', 'name']);

        return view('org.billing', [
            'tenant' => $tenantModel,
            'packages' => $packages,
            'currentPackage' => $user->currentPackage,
            'billingHistories' => $billingHistories,
            'apiToken' => $token,
            'organizations' => $userOrganizations,
        ]);
    }

    public function upgrade(Request $request, string $tenant)
    {
        $request->validate([
            'package_id' => 'required|numeric',
        ]);

        $tenantModel = tenant();
        if (! $tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        // Verify package exists in central database
        $newPackage = OrganizationPackage::on('central')->findOrFail($request->package_id);

        /** @var User $user */
        $user = $request->user();

        // Check if user's package is already this one
        if ($user->package_id == $newPackage->id) {
            return back()->with('info', 'You are already subscribed to this plan.');
        }

        // For AJAX requests, return JSON with payment intent
        if ($request->expectsJson() || $request->header('Accept') === 'application/json') {
            return response()->json([
                'success' => true,
                'message' => 'Starting payment process for plan upgrade',
                'package' => $newPackage,
                'tenant' => [
                    'id' => $tenantModel->id,
                    'name' => $tenantModel->name,
                ],
                'action' => 'upgrade',
            ]);
        }

        // Fallback for non-AJAX: redirect back with info (payment handled via Stripe flow)
        return back()->with('info', 'Please complete payment to activate the '.$newPackage->name.' plan.');
    }

}
