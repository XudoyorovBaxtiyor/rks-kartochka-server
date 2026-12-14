<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Kamera veb-ilovasi uchun: Authorization: Bearer <RKS_API_TOKEN> */
class ApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('rks.api_token');
        if ($token === '') {
            return response()->json(['error' => 'RKS_API_TOKEN sozlanmagan - API yopiq'], 503);
        }
        if (! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['error' => "Token noto'g'ri"], 401);
        }

        return $next($request);
    }
}
