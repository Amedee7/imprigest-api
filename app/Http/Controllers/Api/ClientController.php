<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\NoteClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    // ── GET /api/clients ──────────────────────────────────────────────────
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Client::query();

        if ($request->filled('search')) {
            $query->search($request->search);
        }
        if ($request->filled('type')) {
            $query->ofType($request->type);
        }
        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        $sortBy  = $request->get('sort_by', 'nom');
        $sortDir = $request->get('sort_dir', 'asc');
        $allowed = ['nom', 'created_at', 'nb_commandes', 'ca_total', 'derniere_commande_at'];
        if (in_array($sortBy, $allowed)) {
            $query->orderBy($sortBy, $sortDir === 'desc' ? 'desc' : 'asc');
        }

        $clients = $query->paginate($request->get('per_page', 20));

        return ClientResource::collection($clients);
    }

    // ── POST /api/clients ─────────────────────────────────────────────────
    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        AuditLog::log('create', 'clients', $client->id, null, $client->toArray());

        return response()->json([
            'message' => 'Client créé avec succès.',
            'client'  => new ClientResource($client),
        ], 201);
    }

    // ── GET /api/clients/{client} ─────────────────────────────────────────
    public function show(Client $client): JsonResponse
    {
        $client->load(['notesClients.user', 'createdBy']);

        return response()->json([
            'client' => new ClientResource($client),
        ]);
    }

    // ── PUT /api/clients/{client} ─────────────────────────────────────────
    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $avant = $client->toArray();
        $client->update($request->validated());

        AuditLog::log('update', 'clients', $client->id, $avant, $client->fresh()->toArray());

        return response()->json([
            'message' => 'Client mis à jour avec succès.',
            'client'  => new ClientResource($client->fresh()),
        ]);
    }

    // ── DELETE /api/clients/{client} ──────────────────────────────────────
    public function destroy(Client $client): JsonResponse
    {
        AuditLog::log('delete', 'clients', $client->id, $client->toArray());
        $client->delete();

        return response()->json(['message' => 'Client supprimé avec succès.']);
    }

    // ── PATCH /api/clients/{client}/toggle-actif ──────────────────────────
    public function toggleActif(Client $client): JsonResponse
    {
        $client->update(['actif' => ! $client->actif]);

        AuditLog::log(
            $client->actif ? 'activate' : 'deactivate',
            'clients', $client->id
        );

        return response()->json([
            'message' => $client->actif ? 'Client activé.' : 'Client désactivé.',
            'actif'   => $client->actif,
        ]);
    }

    // ── GET /api/clients/search?q=... (autocomplete commandes) ───────────
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2']]);

        $clients = Client::actif()
            ->search($request->q)
            ->select(['id', 'nom', 'prenom', 'denomination', 'type', 'telephone', 'remise'])
            ->limit(10)
            ->get()
            ->map(fn ($c) => [
                'id'          => $c->id,
                'nom_complet' => $c->nom_complet,
                'initiales'   => $c->initiales,
                'type'        => $c->type,
                'telephone'   => $c->telephone,
                'remise'      => $c->remise,
            ]);

        return response()->json(['clients' => $clients]);
    }

    // ── POST /api/clients/{client}/notes ──────────────────────────────────
    public function storeNote(Request $request, Client $client): JsonResponse
    {
        $request->validate([
            'contenu' => ['required', 'string', 'max:2000'],
        ]);

        $note = $client->notesClients()->create(['contenu' => $request->contenu]);
        $note->load('user');

        return response()->json([
            'message' => 'Note ajoutée.',
            'note'    => [
                'id'         => $note->id,
                'contenu'    => $note->contenu,
                'created_at' => $note->created_at->toISOString(),
                'auteur'     => $note->user?->nom_complet,
            ],
        ], 201);
    }

    // ── DELETE /api/clients/{client}/notes/{note} ─────────────────────────
    public function destroyNote(Client $client, NoteClient $note): JsonResponse
    {
        if ($note->user_id !== auth()->id() && ! auth()->user()->isAdmin()) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $note->delete();

        return response()->json(['message' => 'Note supprimée.']);
    }

    // ── GET /api/clients/{client}/stats ───────────────────────────────────
    public function stats(Client $client): JsonResponse
    {
        return response()->json([
            'stats' => [
                'nb_commandes'         => $client->nb_commandes,
                'ca_total'             => $client->ca_total,
                'derniere_commande_at' => $client->derniere_commande_at?->toISOString(),
                'remise'               => $client->remise,
                'delai_paiement'       => $client->delai_paiement,
            ],
        ]);
    }
}
