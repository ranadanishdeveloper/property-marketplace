<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OrgUserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with(['vendorProfile', 'sellerProfile', 'roles'])
            ->where('is_super_admin', false)
            ->get()
            ->map(function ($user) {
                $role = 'buyer';
                if ($user->vendorProfile) {
                    $role = 'vendor';
                } elseif ($user->sellerProfile) {
                    $role = 'seller';
                }

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'roles' => $user->roles->pluck('slug'),
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'profile' => $user->vendorProfile ?? $user->sellerProfile,
                ];
            });

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'role' => 'required|in:vendor,seller,buyer',
            'user_name' => 'required|string|max:255',
            'user_email' => 'required|email|unique:users,email',
            'user_password' => 'required|min:6',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $validated['user_name'],
                'email' => $validated['user_email'],
                'password' => Hash::make($validated['user_password']),
                'email_verified_at' => now(),
            ]);

            if ($validated['role'] === 'vendor') {
                VendorProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?? $validated['user_name'],
                    'description' => '',
                    'status' => 'active',
                ]);
            } elseif ($validated['role'] === 'seller') {
                SellerProfile::create([
                    'user_id' => $user->id,
                    'company_name' => $validated['company_name'] ?? $validated['user_name'],
                    'description' => '',
                    'status' => 'active',
                ]);
            }

            $role = Role::where('slug', $validated['role'])->first();
            if ($role) {
                $user->roles()->attach($role->id);
            }

            // Activate free plan for the user's role
            $subscriptionService = new SubscriptionService();
            $subscription = $subscriptionService->activateFreePlan($user, $validated['role']);

            if (!$subscription) {
                \Log::warning("Failed to activate free plan for user {$user->id}, role {$validated['role']}");
            }

            DB::commit();

            return response()->json([
                'message' => 'User created successfully!',
                'user' => $user,
                'role' => $validated['role'],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to create user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, int $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        $validated = $request->validate([
            'user_name' => 'sometimes|string|max:255',
            'user_email' => 'sometimes|email|unique:users,email,'.$id,
            'role' => 'sometimes|in:vendor,seller,buyer',
            'company_name' => 'nullable|string|max:255',
        ]);

        if (isset($validated['user_name'])) {
            $user->name = $validated['user_name'];
        }

        if (isset($validated['user_email'])) {
            $user->email = $validated['user_email'];
        }

        $user->save();

        if (isset($validated['role'])) {
            $role = Role::where('slug', $validated['role'])->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }
        }

        if (isset($validated['company_name']) && $user->vendorProfile) {
            $user->vendorProfile->update(['company_name' => $validated['company_name']]);
        } elseif (isset($validated['company_name']) && $user->sellerProfile) {
            $user->sellerProfile->update(['company_name' => $validated['company_name']]);
        }

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($user->is_super_admin) {
            return response()->json(['message' => 'Cannot delete the organisation admin.'], 403);
        }

        $currentUser = $request->user();
        if ($user->id === $currentUser->id) {
            return response()->json(['message' => 'Cannot delete yourself.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function roles(Request $request)
    {
        $roles = Role::all();

        return response()->json($roles);
    }
}
