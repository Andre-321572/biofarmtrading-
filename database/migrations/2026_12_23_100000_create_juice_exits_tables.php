<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bons de sortie des bouteilles de jus (330 ml), établis par le comptable.
     * Stock de jus = bouteilles produites (rapports du service Jus) - bouteilles sorties.
     */
    public function up(): void
    {
        Schema::create('juice_exits', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();          // BSJ-YYYYMMDD-XXX
            $table->string('numero_bon', 50)->nullable();     // N° du carnet papier (facultatif)
            $table->date('date_sortie');
            $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $table->string('destination');                    // client ou boutique
            $table->text('observation')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('juice_exit_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('juice_exit_id')->constrained('juice_exits')->cascadeOnDelete();
            $table->string('variante'); // ananas, ananas_bissap, ananas_gingembre, ananas_epice
            $table->unsignedInteger('quantite');
            $table->timestamps();

            $table->unique(['juice_exit_id', 'variante']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('juice_exit_lines');
        Schema::dropIfExists('juice_exits');
    }
};
