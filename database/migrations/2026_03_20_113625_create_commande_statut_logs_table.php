<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historique des changements de statut
        Schema::create('commande_statut_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('statut_avant')->nullable();
            $table->string('statut_apres');
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->index('commande_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_statut_logs');
    }
};
