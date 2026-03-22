<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Fournisseurs ──────────────────────────────────────────────────────
        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();

            $table->string('nom');
            $table->string('telephone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('adresse')->nullable();
            $table->string('nif', 50)->nullable();

            $table->boolean('actif')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // ── Bons de commande fournisseur ──────────────────────────────────────
        Schema::create('bons_commande_fournisseur', function (Blueprint $table) {
            $table->id();

            $table->string('numero', 30)->unique();          // BCF-2025-00001
            $table->foreignId('fournisseur_id')->constrained()->restrictOnDelete();

            $table->enum('statut', [
                'brouillon',
                'envoye',
                'partiellement_recu',
                'recu',
                'annule',
            ])->default('brouillon');

            $table->date('date_commande');
            $table->date('date_livraison_prevue')->nullable();
            $table->date('date_livraison_reelle')->nullable();

            $table->unsignedBigInteger('montant_total')->default(0);
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('fournisseur_id');
            $table->index('statut');
        });

        // ── Lignes des bons de commande ───────────────────────────────────────
        Schema::create('lignes_bon_commande', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bon_commande_id')
                ->constrained('bons_commande_fournisseur')
                ->cascadeOnDelete();

            $table->foreignId('produit_id')
                ->constrained('produits_stock')
                ->restrictOnDelete();

            $table->decimal('quantite_commandee', 10, 2);
            $table->decimal('quantite_recue', 10, 2)->default(0);
            $table->unsignedInteger('prix_unitaire');
            $table->unsignedBigInteger('montant_total');   // quantite × prix

            $table->timestamps();

            $table->index('bon_commande_id');
            $table->index('produit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_bon_commande');
        Schema::dropIfExists('bons_commande_fournisseur');
        Schema::dropIfExists('fournisseurs');
    }
};
