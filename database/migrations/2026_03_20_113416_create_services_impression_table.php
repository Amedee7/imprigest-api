<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services_impression', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->enum('categorie', [
                'impression', 'photocopie', 'saisie',
                'calligraphie', 'recus_carnets', 'reliure',
                'plastification', 'autre'
            ]);
            $table->string('unite')->default('page'); // page, piece, heure, carnet
            $table->unsignedInteger('prix_unitaire');  // FCFA
            $table->boolean('actif')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Tarifs dégressifs par quantité
        Schema::create('tarifs_degressifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services_impression')->cascadeOnDelete();
            $table->unsignedInteger('qte_min');
            $table->unsignedInteger('qte_max')->nullable(); // null = illimité
            $table->unsignedInteger('prix_unitaire'); // FCFA
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifs_degressifs');
        Schema::dropIfExists('services_impression');
    }
};
