<?php

use App\Models\Arrivage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rattache aux arrivages les lots de production encore non liés, avec la
     * correspondance tolérante des N° de lot (« Lot 286/ANA » = bon 286/ANAS/2026).
     * Seuls les arrivages arrivés au plus tard le jour du rapport sont retenus.
     * Sans effet sur les lots déjà liés : peut être relancée sans risque.
     */
    public function up(): void
    {
        DB::table('production_report_lots')
            ->join('production_reports', 'production_reports.id', '=', 'production_report_lots.production_report_id')
            ->whereNull('production_report_lots.arrivage_id')
            ->whereNotNull('production_report_lots.numero_lot')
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
        // Rien à annuler : les liens créés restent valides.
    }
};
