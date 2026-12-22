<?php

use App\Models\Arrivage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lie chaque lot du rapport journalier de production à l'arrivage
     * correspondant (via le N° de lot = N° de bon d'arrivage) et conserve
     * le poids total de matière première de cet arrivage.
     */
    public function up(): void
    {
        Schema::table('production_report_lots', function (Blueprint $table) {
            $table->foreignId('arrivage_id')->nullable()->after('numero_lot')
                ->constrained('arrivages')->nullOnDelete();
            $table->decimal('poids_matiere_premiere_kg', 10, 2)->nullable()->after('arrivage_id');
        });

        // Rattache les lots déjà saisis aux arrivages existants
        // (uniquement des arrivages arrivés au plus tard le jour du rapport).
        DB::table('production_report_lots')
            ->join('production_reports', 'production_reports.id', '=', 'production_report_lots.production_report_id')
            ->select('production_report_lots.id', 'production_report_lots.numero_lot', 'production_reports.date_rapport')
            ->orderBy('production_report_lots.id')
            ->chunkById(200, function ($lots) {
                foreach ($lots as $lot) {
                    $arrivage = Arrivage::findByLotNumber($lot->numero_lot, $lot->date_rapport);
                    if (!$arrivage) {
                        continue;
                    }
                    DB::table('production_report_lots')->where('id', $lot->id)->update([
                        'arrivage_id' => $arrivage->id,
                        'poids_matiere_premiere_kg' => round((float) $arrivage->total_general, 2),
                    ]);
                }
            }, 'production_report_lots.id', 'id');
    }

    public function down(): void
    {
        Schema::table('production_report_lots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('arrivage_id');
            $table->dropColumn('poids_matiere_premiere_kg');
        });
    }
};
