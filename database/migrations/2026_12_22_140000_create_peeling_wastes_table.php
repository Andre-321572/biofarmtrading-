<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rebuts de pelage (déchets du pelage), saisis par le service Arrivage.
     * Chaque pesée est rattachée à un lot d'arrivage ; un lot peut être pelé
     * sur plusieurs jours, d'où plusieurs pesées par lot.
     */
    public function up(): void
    {
        Schema::create('peeling_wastes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arrivage_id')->constrained('arrivages')->cascadeOnDelete();
            $table->date('date_pelage');
            $table->decimal('poids_kg', 10, 2);
            $table->string('observation')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['arrivage_id', 'date_pelage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peeling_wastes');
    }
};
