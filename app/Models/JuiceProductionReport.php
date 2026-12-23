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
        'observations_statut',
        'observations_signalees_le',
        'observations_traitees_le',
        'observations_traitees_par',
        'observations_reponse',
    ];

    /** Suivi des observations par le comptable. */
    public const OBS_A_TRAITER = 'a_traiter';
    public const OBS_TRAITEE = 'traitee';

    protected $casts = [
        'date_production' => 'date',
        'tamis_debut' => 'integer',
        'tamis_fin' => 'integer',
        'bassines_debut' => 'integer',
        'bassines_fin' => 'integer',
        'observations_signalees_le' => 'datetime',
        'observations_traitees_le' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lines()
    {
        return $this->hasMany(JuiceProductionLine::class)->orderBy('id');
    }

    /** Comptable qui a traité les observations. */
    public function traitePar()
    {
        return $this->belongsTo(User::class, 'observations_traitees_par');
    }

    public function scopeObservationsATraiter($query)
    {
        return $query->where('observations_statut', self::OBS_A_TRAITER);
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

    // --- Observations transmises au comptable ------------------------------

    /**
     * Observations du rapport : matériel, générales et raisons du non-étiquetage
     * (uniquement pour les variantes qui ont des bouteilles non étiquetées).
     *
     * @return array{materiel: string, generales: string, non_etiquetage: array<int, array{variante: string, label: string, bouteilles: int, raison: string}>}
     */
    public function getObservationsAttribute(): array
    {
        $nonEtiquetage = [];
        foreach ($this->lines as $line) {
            $raison = trim((string) $line->raison_non_etiquetage);
            if ($line->bouteilles_non_etiquetees > 0 && $raison !== '') {
                $nonEtiquetage[] = [
                    'variante' => $line->variante,
                    'label' => $line->label,
                    'bouteilles' => $line->bouteilles_non_etiquetees,
                    'raison' => $raison,
                ];
            }
        }

        return [
            'materiel' => trim((string) $this->notes_materiel),
            'generales' => trim((string) $this->notes),
            'non_etiquetage' => $nonEtiquetage,
        ];
    }

    public static function observationsRenseignees(array $observations): bool
    {
        return $observations['materiel'] !== ''
            || $observations['generales'] !== ''
            || count($observations['non_etiquetage']) > 0;
    }

    public function hasObservations(): bool
    {
        return self::observationsRenseignees($this->observations);
    }

    public function getObservationsATraiterAttribute(): bool
    {
        return $this->observations_statut === self::OBS_A_TRAITER;
    }

    public function getObservationsTraiteesAttribute(): bool
    {
        return $this->observations_statut === self::OBS_TRAITEE;
    }

    /**
     * Met à jour le suivi après l'enregistrement du rapport.
     * Les observations sont (re)transmises au comptable quand elles sont nouvelles
     * ou qu'elles ont changé ; sans observation, le suivi est retiré.
     *
     * @param  array|null  $avant  Observations avant la modification (null à la création)
     * @return bool  true si les observations viennent d'être transmises au comptable
     */
    public function syncObservations(?array $avant = null): bool
    {
        $this->load('lines');
        $apres = $this->observations;

        if (!self::observationsRenseignees($apres)) {
            $this->forceFill([
                'observations_statut' => null,
                'observations_signalees_le' => null,
                'observations_traitees_le' => null,
                'observations_traitees_par' => null,
                'observations_reponse' => null,
            ])->save();

            return false;
        }

        // Rien n'a changé : le suivi en cours est conservé (à traiter ou déjà traité)
        if ($avant !== null && $avant == $apres && $this->observations_statut !== null) {
            return false;
        }

        $this->forceFill([
            'observations_statut' => self::OBS_A_TRAITER,
            'observations_signalees_le' => now(),
            'observations_traitees_le' => null,
            'observations_traitees_par' => null,
            'observations_reponse' => null,
        ])->save();

        return true;
    }
}
