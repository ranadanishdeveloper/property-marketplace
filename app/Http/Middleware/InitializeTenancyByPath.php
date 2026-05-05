<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Facades\Tenancy;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancyByPath
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = null;

        // First, try to get tenant from X-Tenant-Slug header (for API requests from tenant pages)
        $tenantSlug = $request->header('X-Tenant-Slug');
        if ($tenantSlug) {
            $tenant = Tenant::find($tenantSlug);
        }

        // Second, try to get tenant from request body (tenant parameter from frontend)
        if (! $tenant) {
            $tenantParam = $request->input('tenant');
            if ($tenantParam) {
                $tenant = Tenant::find($tenantParam);
            }
        }

        // Third, try to get tenant from Origin header (for API requests from frontend tenant pages)
        if (! $tenant) {
            $origin = $request->header('Origin') ?: $request->header('Referer');
            if ($origin) {
                $host = parse_url($origin, PHP_URL_HOST);
                $path = parse_url($origin, PHP_URL_PATH);

                // Check domain table
                $domain = Domain::where('domain', $host)->first();
                if ($domain) {
                    $tenant = $domain->tenant;
                }

                // Fallback: check if path starts with tenant slug
                if (! $tenant && $path) {
                    $segments = explode('/', trim($path, '/'));
                    if (! empty($segments[0])) {
                        $tenant = Tenant::find($segments[0]);
                    }
                }
            }
        }

        // Fallback: check request host (e.g., itechleadzllc.localhost)
        if (! $tenant && $request->getHost()) {
            $domain = Domain::where('domain', $request->getHost())->first();
            if ($domain) {
                $tenant = $domain->tenant;
            }
        }

        // Fallback: check path for tenant slug (e.g., /itechleadzllc/api/user/signup)
        if (! $tenant) {
            $path = $request->path();
            $segments = explode('/', $path);
            if (! empty($segments[0]) && $segments[0] !== 'api') {
                $tenant = Tenant::find($segments[0]);
            }
        }

        if ($tenant) {
            if (in_array($tenant->status, ['suspended', 'expired'])) {
                return $this->handleSuspendedOrExpired($request, $tenant);
            }

            Tenancy::initialize($tenant);
        }

        return $next($request);
    }

    private function handleSuspendedOrExpired(Request $request, Tenant $tenant): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            $message = $tenant->status === 'suspended'
                ? 'Organization is suspended. Please contact support.'
                : 'Organization subscription has expired. Please renew to continue.';
            
            return response()->json(['message' => $message], 403);
        }

        return response()->view('tenant.suspended', [
            'tenant' => $tenant,
            'status' => $tenant->status,
        ], 403);
    }
}
