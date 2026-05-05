<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateFrontendUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?: Auth::guard('web')->user();

        if (! $user && $request->bearerToken()) {
            $model = Sanctum::$personalAccessTokenModel;
            $accessToken = $model::findToken($request->bearerToken());

            if ($accessToken && $accessToken->tokenable) {
                $user = $accessToken->tokenable->withAccessToken($accessToken);

                Auth::shouldUse('web');
                Auth::guard('web')->setUser($user);
                $request->setUserResolver(fn () => $user);

                $accessToken->forceFill(['last_used_at' => now()])->save();
            }
        }

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
