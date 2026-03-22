<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();

            // ── Numérotation ──────────────────────────────────────────────
            $table->string('numero', 30)->unique(); // CMD-2025-00001

            // ── Relations ─────────────────────────────────────────────────
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services_impression')->restrictOnDelete();
            $table->foreignId('operateur_id')->nullable()->constrained('users')->nullOnDelete();

            // ── Détails de la prestation ──────────────────────────────────
            $table->enum('format', ['A0','A1','A2','A3','A4','A5','personnalise'])->default('A4');
            $table->string('format_custom')->nullable(); // si format = personnalise
            $table->enum('couleur', ['nb', 'couleur'])->default('nb');
            $table->enum('recto_verso', ['recto', 'recto_verso'])->default('recto');
            $table->unsignedInteger('quantite')->default(1);
            $table->unsignedInteger('nb_pages')->default(1);   // pour saisie/calligraphie
            $table->text('instructions')->nullable();
            $table->string('fichier_path')->nullable();        // chemin du fichier uploadé

            // ── Tarification ──────────────────────────────────────────────
            $table->unsignedInteger('prix_unitaire');         // prix appliqué au moment de la commande
            $table->unsignedTinyInteger('remise')->default(0); // % remise client
            $table->enum('priorite', ['normale', 'urgente', 'express'])->default('normale');
            $table->unsignedTinyInteger('supplement_priorite')->default(0); // % supplément
            $table->unsignedBigInteger('montant_ht');          // avant remise
            $table->unsignedBigInteger('montant_remise')->default(0);
            $table->unsignedBigInteger('montant_total');       // après remise + supplément
            $table->unsignedBigInteger('montant_paye')->default(0);
            $table->unsignedBigInteger('solde')->default(0);   // montant_total - montant_paye

            // ── Statut & Suivi ─────────────────────────────────────────────
            $table->enum('statut', [
                'brouillon',
                'en_attente',
                'en_cours',
                'termine',
                'livre',
                'annule',
            ])->default('en_attente');

            $table->timestamp('date_livraison_souhaitee')->nullable();
            $table->timestamp('date_livraison_reelle')->nullable();
            $table->text('notes_internes')->nullable();

            // ── Méta ───────────────────────────────────────────────────────
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // ── Index ──────────────────────────────────────────────────────
            $table->index('statut');
            $table->index('client_id');
            $table->index('created_at');
            $table->index('date_livraison_souhaitee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commandes');
    }
};
