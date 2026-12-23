<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bon de sortie de bouteilles de jus (330 ml).
 * Chaque bon diminue le stock de jus : stock = produites - sorties.
 */
class JuiceExit extends Model
{
    protected $fillable = [
        'reference',
        'numero_bon',
        'date_sortie',
        'shop_id',
        'destination',
        'observation',
        'user_id',
    ];

    protected $casts = [
        'date_sortie' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function lines()
    {
        return $this->hasMany(JuiceExitLine::class)->orderBy('id');
    }

    /**
     * Référence unique : BSJ-YYYYMMDD-XXX
     */
    public static function generateUniqueReference(?string $date = null): string
    {
        $prefix = 'BSJ-' . date('Ymd', strtotime($date ?: 'today')) . '-';

        $max = self::where('reference', 'like', $prefix . '%')->pluck('reference')
            ->map(fn ($ref) => (int) substr($ref, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Ligne d'une variante donnée (ou null). */
    public function line(string $variante): ?JuiceExitLine
    {
        return $this->lines->firstWhere('variante', $variante);
    }

    public function getTotalBouteillesAttribute(): int
    {
        return (int) $this->lines->sum('quantite');
    }

    public function getTotalVolumeLitresAttribute(): float
    {
        return JuiceProductionLine::volumeLitres($this->total_bouteilles);
    }

    /**
     * Bouteilles sorties par variante.
     * $saufSortieId : bon à ne pas compter (modification de ce bon).
     *
     * @return array<string, int>
     */
    public static function sortiesParVariante(?int $saufSortieId = null): array
    {
        $rows = JuiceExitLine::query()
            ->when($saufSortieId, fn ($q) => $q->where('juice_exit_id', '!=', $saufSortieId))
            ->selectRaw('variante, SUM(quantite) as total')
            ->groupBy('variante')
            ->pluck('total', 'variante');

        $result = [];
        foreach (JuiceProductionLine::VARIANTES as $key => $variante) {
            $result[$key] = (int) ($rows[$key] ?? 0);
        }

        return $result;
    }

    /**
     * Stock de jus par variante (et total) : produites - sorties.
     *
     * @return array{variantes: array<string, array{label: string, produites: int, sorties: int, stock: int}>, total: array{produites: int, sorties: int, stock: int}}
     */
    public static function stock(?int $saufSortieId = null): array
    {
        $production = JuiceProductionLine::bottleTotals()['variantes'];
        $sorties = self::sortiesParVariante($saufSortieId);

        $variantes = [];
        foreach (JuiceProductionLine::VARIANTES as $key => $variante) {
            $produites = $production[$key]['produites'] ?? 0;
            $variantes[$key] = [
                'label' => $variante['label'],
                'produites' => $produites,
                'sorties' => $sorties[$key],
                'stock' => $produites - $sorties[$key],
            ];
        }

        $total = [];
        foreach (['produites', 'sorties', 'stock'] as $col) {
            $total[$col] = array_sum(array_column($variantes, $col));
        }

        return ['variantes' => $variantes, 'total' => $total];
    }
}
