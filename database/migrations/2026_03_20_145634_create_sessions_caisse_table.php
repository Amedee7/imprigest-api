<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── Sessions de caisse (une par journée de travail) ───────────────────
        Schema::create('sessions_caisse', function (Blueprint $table) {
            $table->id();

            $table->date('date')->unique();                        // une seule session par jour
            $table->unsignedBigInteger('solde_ouverture')->default(0); // FCFA
            $table->unsignedBigInteger('solde_cloture')->nullable();   // null = encore ouverte

            $table->enum('statut', ['ouverte', 'cloturee'])->default('ouverte');

            $table->timestamp('ouvert_a')->nullable();
            $table->timestamp('cloture_a')->nullable();

            $table->foreignId('ouvert_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cloture_par')->nullable()->constrained('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('date');
            $table->index('statut');
        });

        // ── Transactions de caisse ────────────────────────────────────────────
        Schema::create('transactions_caisse', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')->constrained('sessions_caisse')->restrictOnDelete();

            $table->enum('type', ['encaissement', 'depense', 'ajustement']);

            // Montant toujours positif — le type détermine le sens
            $table->unsignedBigInteger('montant');

            $table->enum('mode_paiement', [
                'especes',
                'orange_money',
                'moov_money',
                'virement',
                'cheque',
                'autre',
            ])->default('especes');

            $table->string('libelle');                      // description courte
            $table->text('notes')->nullable();

            // Lien optionnel vers une commande (encaissement)
            $table->foreignId('commande_id')->nullable()->constrained()->nullOnDelete();

            // Lien optionnel vers une facture
            $table->foreignId('facture_id')->nullable();    // FK ajoutée après création factures

            $table->string('reference', 100)->nullable();   // N° chèque, référence virement…

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('session_id');
            $table->index('type');
            $table->index('commande_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions_caisse');
        Schema::dropIfExists('sessions_caisse');
    }
};
