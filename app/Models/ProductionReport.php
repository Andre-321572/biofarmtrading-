<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'date_rapport',
        'nombre_ouvriers',
        'nombre_ouvriers_absents',
        'nombre_ouvriers_repos',
        'nombre_couteaux_debut',
        'nombre_couteaux_fin',
        'nombre_ciseaux_debut',
        'nombre_ciseaux_fin',
        'lots_peles',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'date_rapport' => 'date',
        'nombre_ouvriers' => 'integer',
        'nombre_ouvriers_absents' => 'integer',
        'nombre_ouvriers_repos' => 'integer',
        'nombre_couteaux_debut' => 'integer',
        'nombre_couteaux_fin' => 'integer',
        'nombre_ciseaux_debut' => 'integer',
        'nombre_ciseaux_fin' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lots()
    {
        return $this->hasMany(ProductionReportLot::class);
    }

    /**
     * Génère une référence unique pour un rapport de production pour une date donnée.
     * Format: PROD-YYYYMMDD-XXX
     */
    public static function generateUniqueReference(?string $date = null): string
    {
        $dateStr = date('Ymd', strtotime($date ?: 'today'));
        $prefix = 'PROD-' . $dateStr . '-';

        // Récupère toutes les références existantes pour ce préfixe de date
        $existingReferences = self::where('reference', 'like', $prefix . '%')
            ->pluck('reference')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingReferences as $ref) {
            $seqPart = substr($ref, strlen($prefix));
            if (is_numeric($seqPart)) {
                $maxNumber = max($maxNumber, (int) $seqPart);
            }
        }

        $nextNumber = $maxNumber + 1;
        $reference = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        // Garantie supplémentaire de non-collision
        while (in_array($reference, $existingReferences, true) || self::where('reference', $reference)->exists()) {
            $nextNumber++;
            $reference = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        return $reference;
    }

    public function getTotalDeclayeAttribute(): float
    {
        return (float) $this->lots->sum('quantite_declayee_kg');
    }

    /**
     * Poids total de matière première (arrivages) des lots du rapport.
     * Un même lot saisi sur plusieurs lignes n'est compté qu'une fois.
     */
    public function getTotalMatierePremiereAttribute(): float
    {
        return self::sumMatierePremiere($this->lots);
    }

    public static function sumMatierePremiere($lots): float
    {
        return (float) collect($lots)
            ->filter(fn ($lot) => $lot->poids_matiere_premiere_kg !== null)
            ->unique(fn ($lot) => $lot->arrivage_id ?: 'lot:' . Arrivage::normalizeLotNumber($lot->numero_lot))
            ->sum('poids_matiere_premiere_kg');
    }

    /**
     * Poids total des rebuts de pelage des lots du rapport (un même lot n'est compté qu'une fois).
     */
    public function getTotalRebutPelageAttribute(): float
    {
        return self::sumRebutPelage($this->lots);
    }

    public static function sumRebutPelage($lots): float
    {
        return (float) collect($lots)
            ->filter(fn ($lot) => $lot->rebut_pelage_kg !== null)
            ->unique('arrivage_id')
            ->sum(fn ($lot) => $lot->rebut_pelage_kg);
    }

    /** Rebut de pelage en % de la matière première des lots liés, ou null. */
    public static function tauxRebutPelage($lots): ?float
    {
        $lies = collect($lots)->filter(fn ($lot) => $lot->rebut_pelage_kg !== null);
        $mp = self::sumMatierePremiere($lies);

        return $mp > 0 ? round(self::sumRebutPelage($lies) / $mp * 100, 1) : null;
    }

    /**
     * Charge les lots avec leur arrivage et le total des rebuts de pelage (une seule requête).
     */
    public function loadLotsWithRebuts(): static
    {
        return $this->load(['lots.arrivage' => fn ($q) => $q->select('arrivages.*')
            ->withSum('peelingWastes as rebuts_kg', 'poids_kg')]);
    }

    public function getTotalPoidsRclKgAttribute(): float { return (float) $this->lots->sum('poids_rcl_kg'); }
    public function getTotalPoidsMclKgAttribute(): float { return (float) $this->lots->sum('poids_mcl_kg'); }
    public function getTotalPoidsRpsKgAttribute(): float { return (float) $this->lots->sum('poids_rps_kg'); }
    public function getTotalPoidsMpsKgAttribute(): float { return (float) $this->lots->sum('poids_mps_kg'); }
    public function getTotalPoidsLpaKgAttribute(): float { return (float) $this->lots->sum('poids_lpa_kg'); }

    public function getTotalSachets2kgAttribute(): int
    {
        return (int) ($this->lots->sum('sachets_2kg') + $this->lots->sum('sachets_mcl_2kg') + $this->lots->sum('sachets_rcl_2kg') + $this->lots->sum('sachets_rps_2kg') + $this->lots->sum('sachets_mps_2kg') + $this->lots->sum('sachets_lpa_2kg'));
    }

    public function getTotalSachets1kgAttribute(): int
    {
        return (int) ($this->lots->sum('sachets_1kg') + $this->lots->sum('sachets_mcl_1kg') + $this->lots->sum('sachets_rcl_1kg') + $this->lots->sum('sachets_rps_1kg') + $this->lots->sum('sachets_mps_1kg') + $this->lots->sum('sachets_lpa_1kg'));
    }

    public function getTotalSachets500gAttribute(): int
    {
        return (int) $this->lots->sum('sachets_500g');
    }

    public function getTotalSachetsRcl2kgAttribute(): int { return (int) $this->lots->sum('sachets_rcl_2kg'); }
    public function getTotalSachetsRcl1kgAttribute(): int { return (int) $this->lots->sum('sachets_rcl_1kg'); }
    public function getTotalSachetsMcl2kgAttribute(): int { return (int) ($this->lots->sum('sachets_mcl_2kg') + $this->lots->sum('sachets_2kg')); }
    public function getTotalSachetsMcl1kgAttribute(): int { return (int) ($this->lots->sum('sachets_mcl_1kg') + $this->lots->sum('sachets_1kg')); }
    public function getTotalSachetsRps2kgAttribute(): int { return (int) $this->lots->sum('sachets_rps_2kg'); }
    public function getTotalSachetsRps1kgAttribute(): int { return (int) $this->lots->sum('sachets_rps_1kg'); }
    public function getTotalSachetsMps2kgAttribute(): int { return (int) $this->lots->sum('sachets_mps_2kg'); }
    public function getTotalSachetsMps1kgAttribute(): int { return (int) $this->lots->sum('sachets_mps_1kg'); }
    public function getTotalSachetsLpa2kgAttribute(): int { return (int) $this->lots->sum('sachets_lpa_2kg'); }
    public function getTotalSachetsLpa1kgAttribute(): int { return (int) $this->lots->sum('sachets_lpa_1kg'); }
    public function getTotalSachetsLpa100gAttribute(): int { return (int) $this->lots->sum('sachets_lpa_100g'); }

    public function getTotalSachetsAttribute(): int
    {
        return $this->total_sachets_2kg + $this->total_sachets_1kg + $this->total_sachets_500g + $this->total_sachets_lpa_100g;
    }

    public function getTotalDechetsAttribute(): float
    {
        return (float) $this->lots->sum('dechets_kg');
    }

    public function getTotalTtpmAttribute(): float
    {
        return (float) $this->lots->sum('cl_ttpm_kg');
    }

    public function getGroupedLotsAttribute()
    {
        return $this->lots->groupBy('type_produit');
    }
}
