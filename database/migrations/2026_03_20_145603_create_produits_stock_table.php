<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Produits en stock ─────────────────────────────────────────────────
        Schema::create('produits_stock', function (Blueprint $table) {
            $table->id();

            $table->string('designation');
            $table->enum('categorie', [
                'papier',
                'encre_toner',
                'consommable',
                'fourniture',
                'autre',
            ])->default('autre');
            $table->string('reference', 100)->nullable();
            $table->string('unite', 30)->default('unité'); // rame, cartouche, rouleau…

            // ── Stock ─────────────────────────────────────────────────────────
            $table->decimal('quantite', 10, 2)->default(0);
            $table->decimal('seuil_alerte', 10, 2)->default(0);  // alerte si quantite <= seuil
            $table->decimal('seuil_critique', 10, 2)->default(0); // critique si quantite <= seuil

            // ── Prix ──────────────────────────────────────────────────────────
            $table->unsignedInteger('prix_unitaire')->default(0); // FCFA — prix d'achat
            $table->unsignedBigInteger('valeur_stock')->default(0); // quantite × prix_unitaire (dénormalisé)

            $table->boolean('actif')->default(true);
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('categorie');
            $table->index('actif');
        });

        // ── Mouvements de stock ───────────────────────────────────────────────
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();

            $table->foreignId('produit_id')->constrained('produits_stock')->restrictOnDelete();
            $table->enum('type', ['entree', 'sortie', 'ajustement', 'inventaire']);
            $table->decimal('quantite', 10, 2);                 // toujours positif
            $table->decimal('quantite_avant', 10, 2);           // stock avant mouvement
            $table->decimal('quantite_apres', 10, 2);           // stock après mouvement
            $table->unsignedInteger('prix_unitaire')->nullable(); // prix au moment du mouvement

            $table->string('motif')->nullable();                 // ex: "Achat fournisseur", "Consommé pour CMD-2025-00042"
            $table->foreignId('commande_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference_document', 100)->nullable(); // N° bon de commande fournisseur

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('produit_id');
            $table->index('type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock');
        Schema::dropIfExists('produits_stock');
    }
};
