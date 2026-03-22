<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();

            // ── Identification ─────────────────────────────────────────────
            $table->enum('type', ['particulier', 'entreprise', 'institution'])
                ->default('particulier');
            $table->string('nom');                        // nom de famille ou raison sociale
            $table->string('prenom')->nullable();         // prénom (particulier uniquement)
            $table->string('denomination')->nullable();   // nom commercial si différent

            // ── Coordonnées ────────────────────────────────────────────────
            $table->string('telephone', 20)->unique();
            $table->string('telephone2', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('adresse')->nullable();
            $table->string('ville', 100)->nullable()->default('Ouagadougou');
            $table->string('pays', 100)->nullable()->default('Burkina Faso');

            // ── Informations fiscales / légales ────────────────────────────
            $table->string('nif', 50)->nullable();        // Numéro d'Identification Fiscale
            $table->string('rccm', 100)->nullable();      // Registre du Commerce

            // ── Paramètres commerciaux ─────────────────────────────────────
            $table->unsignedTinyInteger('remise')->default(0);     // % de remise (0–100)
            $table->enum('mode_paiement_prefere', [
                'especes', 'orange_money', 'moov_money', 'virement', 'cheque'
            ])->default('especes');
            $table->unsignedInteger('delai_paiement')->default(0); // jours (0 = paiement immédiat)

            // ── Statistiques dénormalisées (mise à jour par observer) ──────
            $table->unsignedInteger('nb_commandes')->default(0);
            $table->unsignedBigInteger('ca_total')->default(0);    // en FCFA
            $table->timestamp('derniere_commande_at')->nullable();

            // ── Gestion ────────────────────────────────────────────────────
            $table->boolean('actif')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // ── Index ──────────────────────────────────────────────────────
            $table->index('type');
            $table->index('actif');
            $table->index('nom');
            $table->index('derniere_commande_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
