<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // ─── POST /api/auth/login ─────────────────────────────────────────────────

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('login', $request->login)->first();

        // Vérification identifiants
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Identifiants incorrects.',
                'errors'  => ['login' => ['Login ou mot de passe invalide.']],
            ], 401);
        }

        // Vérification compte actif
        if (! $user->actif) {
            return response()->json([
                'message' => 'Votre compte est désactivé. Contactez l\'administrateur.',
            ], 403);
        }

        // Révocation des anciens tokens (un seul token actif à la fois)
        $user->tokens()->delete();

        // Création du token avec les abilities du rôle
        $token = $user->createToken(
            name: 'imprigest-' . $user->role,
            abilities: $user->getAbilities(),
            expiresAt: now()->addMinutes(config('sanctum.token_expiration', 480)),
        );

        // Mise à jour de la dernière connexion
        $user->update(['derniere_connexion' => now()]);

        // Audit
        AuditLog::log('login', 'auth', $user->id);

        return response()->json([
            'message'      => 'Connexion réussie.',
            'access_token' => $token->plainTextToken,
            'token_type'   => 'Bearer',
            'expires_at'   => $token->accessToken->expires_at,
            'user'         => $this->formatUser($user),
        ]);
    }

    // ─── POST /api/auth/logout ────────────────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        AuditLog::log('logout', 'auth', $request->user()->id);

        // Révocation du token courant uniquement
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    // ─── POST /api/auth/logout-all ────────────────────────────────────────────

    public function logoutAll(Request $request): JsonResponse
    {
        // Révocation de TOUS les tokens (utile si compte compromis)
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Déconnexion de toutes les sessions réussie.']);
    }

    // ─── GET /api/auth/me ─────────────────────────────────────────────────────

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    // ─── POST /api/auth/refresh ───────────────────────────────────────────────

    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();

        // Révocation de l'ancien token
        $user->currentAccessToken()->delete();

        // Nouveau token
        $token = $user->createToken(
            name: 'imprigest-' . $user->role,
            abilities: $user->getAbilities(),
            expiresAt: now()->addMinutes(config('sanctum.token_expiration', 480)),
        );

        return response()->json([
            'message'      => 'Token renouvelé.',
            'access_token' => $token->plainTextToken,
            'token_type'   => 'Bearer',
            'expires_at'   => $token->accessToken->expires_at,
        ]);
    }

    // ─── POST /api/auth/change-password ──────────────────────────────────────

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'ancien_password'    => ['required', 'string'],
            'nouveau_password'   => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->ancien_password, $user->password)) {
            return response()->json([
                'message' => 'L\'ancien mot de passe est incorrect.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->nouveau_password),
        ]);

        // Révocation de tous les tokens pour forcer reconnexion
        $user->tokens()->delete();

        AuditLog::log('change_password', 'auth', $user->id);

        return response()->json([
            'message' => 'Mot de passe modifié avec succès. Veuillez vous reconnecter.',
        ]);
    }

    // ─── Formatage de la réponse utilisateur ─────────────────────────────────

    private function formatUser(User $user): array
    {
        return [
            'id'                  => $user->id,
            'nom'                 => $user->nom,
            'prenom'              => $user->prenom,
            'nom_complet'         => $user->nom_complet,
            'initiales'           => $user->initiales,
            'login'               => $user->login,
            'email'               => $user->email,
            'telephone'           => $user->telephone,
            'role'                => $user->role,
            'actif'               => $user->actif,
            'derniere_connexion'  => $user->derniere_connexion?->toISOString(),
            'abilities'           => $user->getAbilities(),
        ];
    }
}
