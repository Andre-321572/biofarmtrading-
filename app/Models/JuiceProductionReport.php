<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JuiceProductionReport extends Model
{
    protected $fillable = [
        'reference',
        'date_production',
        'user_id',
        'tamis_debut',
        'tamis_fin',
        'bassines_debut',
        'bassines_fin',
        'notes_materiel',
        'notes',
    ];

    protected $casts = [
        'date_production' => 'date',
        'tamis_debut' => 'integer',
        'tamis_fin' => 'integer',
        'bassines_debut' => 'integer',
        'bassines_fin' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lines()
    {
        return $this->hasMany(JuiceProductionLine::class)->orderBy('id');
    }

    /**
     * Référence unique : JUS-YYYYMMDD-XXX
     */
    public static function generateUniqueReference(?string $date = null): string
    {
        $prefix = 'JUS-' . date('Ymd', strtotime($date ?: 'today')) . '-';

        $max = self::where('reference', 'like', $prefix . '%')->pluck('reference')
            ->map(fn ($ref) => (int) substr($ref, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Ligne d'une variante donnée (ou null si non produite). */
    public function line(string $variante): ?JuiceProductionLine
    {
        return $this->lines->firstWhere('variante', $variante);
    }

    // --- Bouteilles -------------------------------------------------------

    public function getTotalBouteillesAttribute(): int
    {
        return (int) $this->lines->sum('bouteilles_produites');
    }

    public function getTotalCasseesAttribute(): int
    {
        return (int) $this->lines->sum('bouteilles_cassees');
    }

    public function getTotalEtiqueteesAttribute(): int
    {
        return (int) $this->lines->sum('bouteilles_etiquetees');
    }

    /** Volume de jus conditionné (bouteilles de 330 ml), en litres. */
    public function getTotalVolumeLitresAttribute(): float
    {
        return JuiceProductionLine::volumeLitres($this->total_bouteilles);
    }

    /** Bouteilles vides consommées par ce rapport (produites + cassées). */
    public function getBouteillesVidesUtiliseesAttribute(): int
    {
        return $this->total_bouteilles + $this->total_cassees;
    }

    /** Stock de bouteilles vides restant à la date de ce rapport. */
    public function getStockBouteillesVidesAttribute(): int
    {
        return EmptyBottleMovement::stock($this->date_production->toDateString());
    }

    public function getTotalNonEtiqueteesAttribute(): int
    {
        return (int) $this->lines->sum(fn ($l) => $l->bouteilles_non_etiquetees);
    }

    // --- Matériel ----------------------------------------------------------

    /** Tamis manquants en fin de journée (déchirés / défaillants). */
    public function getManqueTamisAttribute(): int
    {
        return max(0, (int) $this->tamis_debut - (int) $this->tamis_fin);
    }

    /** Bassines manquantes en fin de journée (cassées / perdues). */
    public function getManqueBassinesAttribute(): int
    {
        return max(0, (int) $this->bassines_debut - (int) $this->bassines_fin);
    }

    // --- Matières premières -------------------------------------------------

    /**
     * Consommation totale par matière première (toutes variantes confondues).
     *
     * @return array<string, array{label: string, unit: string, value: float}>
     */
    public function getTotalMatieresPremieresAttribute(): array
    {
        $totals = [];
        foreach (JuiceProductionLine::INGREDIENTS as $col => $info) {
            $sum = (float) $this->lines->sum($col);
            if ($sum > 0) {
                $totals[$col] = $info + ['value' => $sum];
            }
        }

        return $totals;
    }
}
