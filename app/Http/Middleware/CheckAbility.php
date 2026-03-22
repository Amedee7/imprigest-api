<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAbility
{
    /**
     * Vérifie que le token Sanctum possède l'ability requise.
     *
     * Usage dans les routes :
     *   ->middleware('ability:commandes:create')
     *   ->middleware('ability:stock:read,stock:update')
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Non authentifié.'], 401);
        }

        foreach ($abilities as $ability) {
            if (! $user->tokenCan($ability) && ! $user->tokenCan('*')) {
                return response()->json([
                    'message'  => 'Action non autorisée pour votre rôle.',
                    'ability'  => $ability,
                ], 403);
            }
        }

        return $next($request);
    }
}
