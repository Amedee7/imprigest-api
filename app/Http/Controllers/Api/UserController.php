<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // ─── GET /api/users ───────────────────────────────────────────────────────

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query();

        // Filtres
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'ilike', "%{$search}%")
                  ->orWhere('prenom', 'ilike', "%{$search}%")
                  ->orWhere('login', 'ilike', "%{$search}%");
            });
        }

        $users = $query->orderBy('nom')->paginate($request->get('per_page', 20));

        return UserResource::collection($users);
    }

    // ─── POST /api/users ──────────────────────────────────────────────────────

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->validated(),
            'password' => Hash::make($request->password),
        ]);

        AuditLog::log('create', 'users', $user->id, null, $user->toArray());

        return response()->json([
            'message' => 'Utilisateur créé avec succès.',
            'user'    => new UserResource($user),
        ], 201);
    }

    // ─── GET /api/users/{id} ──────────────────────────────────────────────────

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    // ─── PUT /api/users/{id} ──────────────────────────────────────────────────

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $avant = $user->toArray();

        $data = $request->validated();

        // Mise à jour du password seulement si fourni
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        AuditLog::log('update', 'users', $user->id, $avant, $user->fresh()->toArray());

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès.',
            'user'    => new UserResource($user->fresh()),
        ]);
    }

    // ─── DELETE /api/users/{id} ───────────────────────────────────────────────

    public function destroy(User $user): JsonResponse
    {
        // Empêcher la suppression de son propre compte
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Vous ne pouvez pas supprimer votre propre compte.',
            ], 422);
        }

        AuditLog::log('delete', 'users', $user->id, $user->toArray());

        $user->delete(); // Soft delete

        return response()->json([
            'message' => 'Utilisateur supprimé avec succès.',
        ]);
    }

    // ─── PATCH /api/users/{id}/toggle-actif ──────────────────────────────────

    public function toggleActif(User $user): JsonResponse
    {
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Vous ne pouvez pas désactiver votre propre compte.',
            ], 422);
        }

        $user->update(['actif' => ! $user->actif]);

        // Révoquer les tokens si désactivé
        if (! $user->actif) {
            $user->tokens()->delete();
        }

        AuditLog::log(
            $user->actif ? 'activate' : 'deactivate',
            'users',
            $user->id
        );

        return response()->json([
            'message' => $user->actif
                ? 'Compte activé avec succès.'
                : 'Compte désactivé avec succès.',
            'actif' => $user->actif,
        ]);
    }

    // ─── POST /api/users/{id}/reset-password ─────────────────────────────────

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'nouveau_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($request->nouveau_password),
        ]);

        // Forcer reconnexion
        $user->tokens()->delete();

        AuditLog::log('reset_password', 'users', $user->id);

        return response()->json([
            'message' => 'Mot de passe réinitialisé avec succès.',
        ]);
    }
}
