<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaisseController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\FactureController;
use App\Http\Controllers\Api\RapportController;
use App\Http\Controllers\Api\ServiceImpressionController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — ImpriGest
|--------------------------------------------------------------------------
|
| Convention de nommage des routes :
|   module.action  →  clients.index, commandes.store, caisse.cloture…
|
| Hiérarchie des middlewares :
|   auth:sanctum          → toutes les routes protégées
|   role:xxx,yyy          → restreint par rôle (CheckRole middleware)
|   ability:xxx           → restreint par ability Sanctum (CheckAbility)
|
| Rôles disponibles :
|   administrateur · superviseur · operateur · caissier · consultant
|
*/

// ══════════════════════════════════════════════════════════════════════════════
// ROUTES PUBLIQUES — sans authentification
// ══════════════════════════════════════════════════════════════════════════════

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')  // 10 tentatives / minute
        ->name('login');
});

// ══════════════════════════════════════════════════════════════════════════════
// ROUTES PROTÉGÉES — token Sanctum obligatoire
// ══════════════════════════════════════════════════════════════════════════════

Route::middleware('auth:sanctum')->group(function () {

    // ──────────────────────────────────────────────────────────────────────────
    // AUTH — gestion de la session (tous les rôles)
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('auth')->name('auth.')->group(function () {
        Route::get( '/me',              [AuthController::class, 'me'])            ->name('me');
        Route::post('/logout',          [AuthController::class, 'logout'])         ->name('logout');
        Route::post('/logout-all',      [AuthController::class, 'logoutAll'])      ->name('logout-all');
        Route::post('/refresh',         [AuthController::class, 'refresh'])        ->name('refresh');
        Route::post('/change-password', [AuthController::class, 'changePassword']) ->name('change-password');
    });

    // ──────────────────────────────────────────────────────────────────────────
    // UTILISATEURS — administrateur uniquement
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('users')
        ->name('users.')
        ->middleware('role:administrateur')
        ->group(function () {
            Route::get('/',                       [UserController::class, 'index'])        ->name('index');
            Route::post('/',                      [UserController::class, 'store'])        ->name('store');
            Route::get('/{user}',                 [UserController::class, 'show'])         ->name('show');
            Route::put('/{user}',                 [UserController::class, 'update'])       ->name('update');
            Route::delete('/{user}',              [UserController::class, 'destroy'])      ->name('destroy');
            Route::patch('/{user}/toggle-actif',  [UserController::class, 'toggleActif'])  ->name('toggle-actif');
            Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
        });

    // ──────────────────────────────────────────────────────────────────────────
    // SERVICES / GRILLE TARIFAIRE
    //   Lecture  → tous les rôles authentifiés
    //   Écriture → administrateur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('services')->name('services.')->group(function () {
        Route::get('/',          [ServiceImpressionController::class, 'index'])->name('index');
        Route::get('/{service}', [ServiceImpressionController::class, 'show']) ->name('show');

        Route::middleware('role:administrateur')->group(function () {
            Route::post('/',         [ServiceImpressionController::class, 'store']) ->name('store');
            Route::put('/{service}', [ServiceImpressionController::class, 'update'])->name('update');
        });
    });

    // ──────────────────────────────────────────────────────────────────────────
    // CLIENTS
    //   Lecture/création  → operateur, caissier, superviseur, administrateur
    //   Suppression       → administrateur
    //   Toggle actif      → administrateur, superviseur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('clients')
        ->name('clients.')
        ->middleware('role:administrateur,superviseur,operateur,caissier')
        ->group(function () {
            // ⚠ Routes statiques avant /{client} pour éviter les conflits de binding
            Route::get('/search', [ClientController::class, 'search'])->name('search');

            Route::get('/',              [ClientController::class, 'index'])->name('index');
            Route::post('/',             [ClientController::class, 'store'])->name('store');
            Route::get('/{client}',      [ClientController::class, 'show']) ->name('show');
            Route::put('/{client}',      [ClientController::class, 'update'])->name('update');
            Route::get('/{client}/stats',[ClientController::class, 'stats']) ->name('stats');

            Route::post('/{client}/notes',          [ClientController::class, 'storeNote'])  ->name('notes.store');
            Route::delete('/{client}/notes/{note}', [ClientController::class, 'destroyNote'])->name('notes.destroy');

            Route::delete('/{client}', [ClientController::class, 'destroy'])
                ->middleware('role:administrateur')
                ->name('destroy');

            Route::patch('/{client}/toggle-actif', [ClientController::class, 'toggleActif'])
                ->middleware('role:administrateur,superviseur')
                ->name('toggle-actif');
        });

    // ──────────────────────────────────────────────────────────────────────────
    // COMMANDES
    //   CRUD           → operateur, caissier, superviseur, administrateur
    //   Suppression    → administrateur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('commandes')
        ->name('commandes.')
        ->middleware('role:administrateur,superviseur,operateur,caissier')
        ->group(function () {
            // ⚠ Routes statiques avant /{commande}
            Route::get('/stats',       [CommandeController::class, 'stats'])     ->name('stats');
            Route::get('/calcul-prix', [CommandeController::class, 'calculPrix'])->name('calcul-prix');

            Route::get('/',            [CommandeController::class, 'index'])->name('index');
            Route::post('/',           [CommandeController::class, 'store'])->name('store');
            Route::get('/{commande}',  [CommandeController::class, 'show']) ->name('show');
            Route::put('/{commande}',  [CommandeController::class, 'update'])->name('update');

            Route::patch('/{commande}/statut',  [CommandeController::class, 'changerStatut'])       ->name('statut');
            Route::post('/{commande}/paiement', [CommandeController::class, 'enregistrerPaiement']) ->name('paiement');
            Route::post('/{commande}/fichier',  [CommandeController::class, 'uploadFichier'])       ->name('fichier');

            Route::delete('/{commande}', [CommandeController::class, 'destroy'])
                ->middleware('role:administrateur')
                ->name('destroy');
        });

    // ──────────────────────────────────────────────────────────────────────────
    // STOCK
    //   Lecture          → tous les rôles authentifiés
    //   Entrée/Sortie    → administrateur, superviseur, operateur
    //   Suppression      → administrateur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('stock')
        ->name('stock.')
        ->group(function () {
            // ⚠ Routes statiques avant /{produit}
            Route::get('/alertes',     [StockController::class, 'alertes'])    ->name('alertes');
            Route::get('/mouvements',  [StockController::class, 'mouvements']) ->name('mouvements');

            Route::get('/',            [StockController::class, 'index'])->name('index');

            Route::middleware('role:administrateur,superviseur,operateur')->group(function () {
                Route::post('/',                   [StockController::class, 'store'])  ->name('store');
                Route::put('/{produit}',           [StockController::class, 'update']) ->name('update');
                Route::post('/{produit}/entree',   [StockController::class, 'entree']) ->name('entree');
                Route::post('/{produit}/sortie',   [StockController::class, 'sortie']) ->name('sortie');
            });

            Route::get('/{produit}', [StockController::class, 'show'])->name('show');

            Route::delete('/{produit}', [StockController::class, 'destroy'])
                ->middleware('role:administrateur')
                ->name('destroy');
        });

    // ──────────────────────────────────────────────────────────────────────────
    // CAISSE
    //   Journal/Solde    → administrateur, superviseur, caissier
    //   Encaissement     → caissier, administrateur
    //   Dépense          → caissier, administrateur
    //   Clôture          → caissier, administrateur
    //   Historique       → administrateur, superviseur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('caisse')
        ->name('caisse.')
        ->middleware('role:administrateur,superviseur,caissier')
        ->group(function () {
            Route::get('/solde',      [CaisseController::class, 'solde'])     ->name('solde');
            Route::get('/journal',    [CaisseController::class, 'journal'])   ->name('journal');
            Route::get('/historique', [CaisseController::class, 'historique'])->name('historique');
            Route::post('/ouvrir',    [CaisseController::class, 'ouvrir'])    ->name('ouvrir');

            Route::middleware('role:administrateur,caissier')->group(function () {
                Route::post('/encaissement', [CaisseController::class, 'encaissement'])->name('encaissement');
                Route::post('/depense',      [CaisseController::class, 'depense'])     ->name('depense');
                Route::post('/cloture',      [CaisseController::class, 'cloture'])     ->name('cloture');
            });
        });

    // ──────────────────────────────────────────────────────────────────────────
    // FACTURES
    //   Lecture          → tous les rôles authentifiés
    //   Paiement         → caissier, administrateur
    //   Export PDF       → tous les rôles authentifiés
    //   Annulation       → administrateur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('factures')
        ->name('factures.')
        ->group(function () {
            Route::get('/',             [FactureController::class, 'index'])->name('index');
            Route::get('/{facture}',    [FactureController::class, 'show']) ->name('show');
            Route::get('/{facture}/pdf',[FactureController::class, 'pdf'])  ->name('pdf');

            Route::middleware('role:administrateur,caissier')->group(function () {
                Route::post('/{facture}/paiement', [FactureController::class, 'paiement'])->name('paiement');
            });

            Route::patch('/{facture}/annuler', [FactureController::class, 'annuler'])
                ->middleware('role:administrateur')
                ->name('annuler');
        });

    // ──────────────────────────────────────────────────────────────────────────
    // RAPPORTS
    //   Tous les rapports → administrateur, superviseur, consultant
    //   Export           → administrateur, superviseur
    // ──────────────────────────────────────────────────────────────────────────

    Route::prefix('rapports')
        ->name('rapports.')
        ->middleware('role:administrateur,superviseur,consultant')
        ->group(function () {
            Route::get('/dashboard',  [RapportController::class, 'dashboard']) ->name('dashboard');
            Route::get('/ca',         [RapportController::class, 'ca'])        ->name('ca');
            Route::get('/commandes',  [RapportController::class, 'commandes']) ->name('commandes');
            Route::get('/clients',    [RapportController::class, 'clients'])   ->name('clients');
            Route::get('/operateurs', [RapportController::class, 'operateurs'])->name('operateurs');
            Route::get('/stock',      [RapportController::class, 'stock'])     ->name('stock');

            Route::middleware('role:administrateur,superviseur')->group(function () {
                Route::get('/export', [RapportController::class, 'export'])->name('export');
            });
        });

});
