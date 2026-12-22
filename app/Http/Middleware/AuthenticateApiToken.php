<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        if ($mode === 'optional' && ! $request->hasHeader('Authorization')) {
            return $next($request);
        }

        $plainToken = $request->bearerToken();
        if (! is_string($plainToken) || trim($plainToken) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masuk terlebih dahulu.',
            ], 401);
        }

        $apiToken = ApiToken::with('user')
            ->where('token', hash('sha256', $plainToken))
            ->first();

        if (! $apiToken || ! $apiToken->user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid atau telah berakhir.',
            ], 401);
        }

        $apiToken->forceFill(['last_used_at' => now()])->save();

        $user = $apiToken->user;
        $request->setUserResolver(static fn () => $user);
        Auth::setUser($user);
        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}
