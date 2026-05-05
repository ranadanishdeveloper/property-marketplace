<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Illuminate\Support\Facades\URL;

class InitializeOrgTenancy
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Only initialize tenancy if we are in the /{tenant}/org prefix and the user has an organization
        if (auth()->check()) {
            $user = auth()->user();
            
            // 1. Try to get tenant from route parameter {tenant}
            $tenantId = $request->route('tenant');
            $tenant = null;

            if ($tenantId) {
                $tenant = Tenant::where('id', $tenantId)
                    ->where('owner_id', $user->id)
                    ->first();
            }

            // 2. Try to get tenant from session fallback
            if (! $tenant) {
                $selectedTenantId = session('selected_tenant_id');
                if ($selectedTenantId) {
                    $tenant = Tenant::where('id', $selectedTenantId)
                        ->where('owner_id', $user->id)
                        ->first();
                }
            }

            // 3. Last fallback: first organization owned by this user
            if (! $tenant) {
                $tenant = Tenant::where('owner_id', $user->id)->first();
            }
            
            if ($tenant) {
                tenancy()->initialize($tenant);
                
                // Set URL defaults so route() helper automatically includes the tenant parameter
                URL::defaults(['tenant' => $tenant->id]);

                // Ensure {tenant} parameter is available for route generation
                $request->route()->setParameter('tenant', $tenant->id);
            } else {
                return redirect()->route('login')->withErrors(['email' => 'Organization not found.']);
            }
        }

        return $next($request);
    }
}
