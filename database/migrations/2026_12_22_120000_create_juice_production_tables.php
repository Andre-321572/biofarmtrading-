<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapport journalier de production des jus (compte "jus").
     */
    public function up(): void
    {
        Schema::create('juice_production_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->date('date_production');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Matériel : tamis et bassines (début / fin de journée)
            $table->unsignedInteger('tamis_debut')->default(0);
            $table->unsignedInteger('tamis_fin')->default(0);
            $table->unsignedInteger('bassines_debut')->default(0);
            $table->unsignedInteger('bassines_fin')->default(0);
            $table->text('notes_materiel')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Une ligne par variante de jus produite dans la journée
        Schema::create('juice_production_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('juice_production_report_id')->constrained('juice_production_reports')->cascadeOnDelete();
            $table->string('variante'); // ananas, ananas_bissap, ananas_gingembre, ananas_epice

            // Matières premières utilisées
            $table->decimal('jus_ananas_litres', 10, 2)->nullable();
            $table->decimal('rebus_ananas_kg', 10, 3)->nullable();
            $table->decimal('eau_litres', 10, 2)->nullable();
            $table->decimal('bissap_g', 10, 2)->nullable();
            $table->decimal('gingembre_kg', 10, 3)->nullable();
            $table->decimal('clou_girofle_g', 10, 2)->nullable();
            $table->decimal('poivre_noir_g', 10, 2)->nullable();
            $table->decimal('brix', 5, 2)->nullable();

            // Bouteilles
            $table->unsignedInteger('bouteilles_produites')->default(0);
            $table->unsignedInteger('bouteilles_cassees')->default(0);
            $table->unsignedInteger('bouteilles_etiquetees')->default(0);
            $table->text('raison_non_etiquetage')->nullable();

            $table->timestamps();

            $table->unique(['juice_production_report_id', 'variante']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('juice_production_lines');
        Schema::dropIfExists('juice_production_reports');
    }
};
