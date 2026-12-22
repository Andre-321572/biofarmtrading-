<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mouvements du stock de bouteilles vides (330 ml) : réceptions, pertes,
     * corrections d'inventaire. Les bouteilles utilisées en production
     * (produites + cassées) sont déduites à partir des rapports de production des jus.
     */
    public function up(): void
    {
        Schema::create('empty_bottle_movements', function (Blueprint $table) {
            $table->id();
            $table->date('date_mouvement');
            $table->string('type'); // reception, perte, ajustement
            $table->integer('quantite'); // signé : + entrée, - sortie
            $table->string('observation')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empty_bottle_movements');
    }
};
