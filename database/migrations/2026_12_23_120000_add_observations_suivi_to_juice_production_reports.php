<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suivi par le comptable des observations des rapports de production des jus
     * (observations sur le matériel, observations générales, raisons du non-étiquetage).
     *
     * observations_statut : null (aucune observation), 'a_traiter' ou 'traitee'.
     */
    public function up(): void
    {
        Schema::table('juice_production_reports', function (Blueprint $table) {
            $table->string('observations_statut', 20)->nullable()->index();
            $table->timestamp('observations_signalees_le')->nullable();
            $table->timestamp('observations_traitees_le')->nullable();
            $table->foreignId('observations_traitees_par')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observations_reponse')->nullable();
        });

        // Rapports déjà saisis qui contiennent des observations : transmis au comptable
        $avecObservations = DB::table('juice_production_reports as r')
            ->where(function ($q) {
                $q->where(fn ($q) => $q->whereNotNull('r.notes_materiel')->where('r.notes_materiel', '<>', ''))
                    ->orWhere(fn ($q) => $q->whereNotNull('r.notes')->where('r.notes', '<>', ''))
                    ->orWhereExists(function ($q) {
                        $q->select(DB::raw(1))
                            ->from('juice_production_lines as l')
                            ->whereColumn('l.juice_production_report_id', 'r.id')
                            ->whereColumn('l.bouteilles_produites', '>', 'l.bouteilles_etiquetees')
                            ->whereNotNull('l.raison_non_etiquetage')
                            ->where('l.raison_non_etiquetage', '<>', '');
                    });
            })
            ->pluck('r.id');

        foreach ($avecObservations->chunk(200) as $ids) {
            DB::table('juice_production_reports')
                ->whereIn('id', $ids->all())
                ->update([
                    'observations_statut' => 'a_traiter',
                    'observations_signalees_le' => DB::raw('updated_at'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('juice_production_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('observations_traitees_par');
            $table->dropIndex(['observations_statut']);
            $table->dropColumn(['observations_statut', 'observations_signalees_le', 'observations_traitees_le', 'observations_reponse']);
        });
    }
};
