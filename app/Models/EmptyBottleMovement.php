<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Mouvement du stock de bouteilles vides (330 ml).
 * Stock = somme des mouvements - bouteilles utilisées dans les rapports de
 * production des jus (bouteilles produites + bouteilles cassées).
 */
class EmptyBottleMovement extends Model
{
    public const TYPES = [
        'reception' => ['label' => 'Réception / achat de bouteilles', 'sign' => 1],
        'perte' => ['label' => 'Perte / casse en stock', 'sign' => -1],
        'ajustement' => ['label' => "Correction d'inventaire", 'sign' => 0], // 0 = signe saisi
    ];

    protected $fillable = [
        'date_mouvement',
        'type',
        'quantite',
        'observation',
        'user_id',
    ];

    protected $casts = [
        'date_mouvement' => 'date',
        'quantite' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }

    /**
     * Bouteilles utilisées en production (produites + cassées),
     * jusqu'à une date incluse et en excluant éventuellement un rapport.
     */
    public static function bouteillesUtilisees(?string $jusquAu = null, ?int $saufRapportId = null): int
    {
        return (int) JuiceProductionLine::query()
            ->whereHas('report', function ($q) use ($jusquAu, $saufRapportId) {
                if ($jusquAu) {
                    $q->whereDate('date_production', '<=', $jusquAu);
                }
                if ($saufRapportId) {
                    $q->whereKeyNot($saufRapportId);
                }
            })
            ->sum(DB::raw('bouteilles_produites + bouteilles_cassees'));
    }

    /**
     * Stock de bouteilles vides (à une date donnée incluse, ou actuel).
     */
    public static function stock(?string $jusquAu = null, ?int $saufRapportId = null): int
    {
        $mouvements = (int) self::query()
            ->when($jusquAu, fn ($q) => $q->whereDate('date_mouvement', '<=', $jusquAu))
            ->sum('quantite');

        return $mouvements - self::bouteillesUtilisees($jusquAu, $saufRapportId);
    }
}
