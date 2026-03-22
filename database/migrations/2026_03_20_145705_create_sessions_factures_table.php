<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Factures ──────────────────────────────────────────────────────────
        Schema::create('factures', function (Blueprint $table) {
            $table->id();

            $table->string('numero', 30)->unique();          // FAC-2025-00001
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('commande_id')->nullable()->constrained()->nullOnDelete();

            $table->enum('type', ['facture', 'proforma', 'avoir'])->default('facture');
            $table->enum('statut', [
                'brouillon',
                'emise',
                'partiellement_payee',
                'payee',
                'annulee',
            ])->default('emise');

            // ── Montants ──────────────────────────────────────────────────────
            $table->unsignedBigInteger('montant_ht');
            $table->unsignedBigInteger('montant_remise')->default(0);
            $table->unsignedBigInteger('montant_ttc');      // montant final après remise
            $table->unsignedBigInteger('montant_paye')->default(0);
            $table->unsignedBigInteger('solde');            // montant_ttc - montant_paye

            // ── Dates ─────────────────────────────────────────────────────────
            $table->date('date_emission');
            $table->date('date_echeance')->nullable();       // date limite de paiement

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('client_id');
            $table->index('statut');
            $table->index('date_emission');
        });

        // ── Paiements de factures ─────────────────────────────────────────────
        Schema::create('paiements_facture', function (Blueprint $table) {
            $table->id();

            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable(); // lien vers transactions_caisse

            $table->unsignedBigInteger('montant');

            $table->enum('mode_paiement', [
                'especes',
                'orange_money',
                'moov_money',
                'virement',
                'cheque',
                'autre',
            ])->default('especes');

            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('paye_le')->useCurrent();
            $table->timestamps();

            $table->index('facture_id');
        });

        // ── FK transactions_caisse.facture_id (ajout différé) ─────────────────
        Schema::table('transactions_caisse', function (Blueprint $table) {
            $table->foreign('facture_id')
                ->references('id')
                ->on('factures')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions_caisse', function (Blueprint $table) {
            $table->dropForeign(['facture_id']);
        });

        Schema::dropIfExists('paiements_facture');
        Schema::dropIfExists('factures');
    }
};
