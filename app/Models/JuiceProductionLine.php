<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JuiceProductionLine extends Model
{
    /** Contenance des bouteilles de jus. */
    public const BOUTEILLE_ML = 330;

    /** Volume de jus (en litres) correspondant à un nombre de bouteilles de 330 ml. */
    public static function volumeLitres(int $bouteilles): float
    {
        return $bouteilles * self::BOUTEILLE_ML / 1000;
    }

    /**
     * Matières premières possibles (colonne => libellé + unité de saisie).
     */
    public const INGREDIENTS = [
        'jus_ananas_litres' => ['label' => "Jus d'ananas", 'unit' => 'L'],
        'rebus_ananas_kg' => ['label' => "Rebus d'ananas séché", 'unit' => 'kg'],
        'eau_litres' => ['label' => 'Eau', 'unit' => 'L'],
        'bissap_g' => ['label' => "Bissap (fleur d'hibiscus)", 'unit' => 'g'],
        'gingembre_kg' => ['label' => 'Gingembre', 'unit' => 'kg'],
        'clou_girofle_g' => ['label' => 'Clou de girofle', 'unit' => 'g'],
        'poivre_noir_g' => ['label' => 'Poivre noir', 'unit' => 'g'],
    ];

    /**
     * Les 4 variantes de jus et leurs matières premières
     * (d'après la fiche "Formule de production des jus").
     */
    public const VARIANTES = [
        'ananas' => [
            'label' => 'Jus Ananas',
            'ingredients' => ['jus_ananas_litres'],
            'formule' => "Jus d'ananas pur",
            'brix' => null,
        ],
        'ananas_bissap' => [
            'label' => 'Jus Ananas Bissap',
            'ingredients' => ['jus_ananas_litres', 'bissap_g'],
            'formule' => "300 g de fleur d'hibiscus pour 20 L de jus d'ananas",
            'brix' => '≥ 14 °B',
        ],
        'ananas_gingembre' => [
            'label' => 'Jus Ananas Gingembre',
            'ingredients' => ['jus_ananas_litres', 'gingembre_kg'],
            'formule' => "1 kg de gingembre pour 20 L de jus d'ananas",
            'brix' => '≤ 12 °B',
        ],
        'ananas_epice' => [
            'label' => 'Jus Ananas Épicé',
            'ingredients' => ['rebus_ananas_kg', 'eau_litres', 'gingembre_kg', 'clou_girofle_g', 'poivre_noir_g'],
            'formule' => "8 kg de rebus d'ananas séché, 20 L d'eau, 1 kg de gingembre, 80 g de clous de girofle, 40 g de poivre noir",
            'brix' => null,
        ],
    ];

    /**
     * Couleurs d'affichage par variante (classes Tailwind : ce fichier est
     * déclaré dans tailwind.config.js > content pour que ces classes soient compilées).
     */
    public const THEMES = [
        'ananas' => ['header' => 'bg-yellow-500 text-yellow-950', 'soft' => 'bg-yellow-50 border-yellow-200', 'text' => 'text-yellow-800', 'ring' => 'focus:border-yellow-500 focus:ring-yellow-500'],
        'ananas_bissap' => ['header' => 'bg-rose-700 text-white', 'soft' => 'bg-rose-50 border-rose-200', 'text' => 'text-rose-800', 'ring' => 'focus:border-rose-500 focus:ring-rose-500'],
        'ananas_gingembre' => ['header' => 'bg-amber-700 text-white', 'soft' => 'bg-amber-50 border-amber-200', 'text' => 'text-amber-800', 'ring' => 'focus:border-amber-500 focus:ring-amber-500'],
        'ananas_epice' => ['header' => 'bg-orange-600 text-white', 'soft' => 'bg-orange-50 border-orange-200', 'text' => 'text-orange-800', 'ring' => 'focus:border-orange-500 focus:ring-orange-500'],
    ];

    /** Raisons proposées (saisie libre possible) quand des bouteilles ne sont pas étiquetées. */
    public const RAISONS_NON_ETIQUETAGE = [
        "Rupture de stock d'étiquettes",
        'Étiquettes défectueuses ou mal imprimées',
        'Bouteilles encore chaudes (refroidissement en cours)',
        'Bouteilles humides ou sales',
        'Manque de colle',
        'Manque de temps (fin de journée)',
    ];

    /** Champs bouteilles / qualité communs à toutes les variantes. */
    public const CHAMPS_COMMUNS = [
        'brix',
        'bouteilles_produites',
        'bouteilles_cassees',
        'bouteilles_etiquetees',
        'raison_non_etiquetage',
    ];

    protected $fillable = [
        'juice_production_report_id',
        'variante',
        'jus_ananas_litres',
        'rebus_ananas_kg',
        'eau_litres',
        'bissap_g',
        'gingembre_kg',
        'clou_girofle_g',
        'poivre_noir_g',
        'brix',
        'bouteilles_produites',
        'bouteilles_cassees',
        'bouteilles_etiquetees',
        'raison_non_etiquetage',
    ];

    protected $casts = [
        'jus_ananas_litres' => 'float',
        'rebus_ananas_kg' => 'float',
        'eau_litres' => 'float',
        'bissap_g' => 'float',
        'gingembre_kg' => 'float',
        'clou_girofle_g' => 'float',
        'poivre_noir_g' => 'float',
        'brix' => 'float',
        'bouteilles_produites' => 'integer',
        'bouteilles_cassees' => 'integer',
        'bouteilles_etiquetees' => 'integer',
    ];

    /**
     * Totaux de bouteilles par variante (et tous jus confondus), calculés en base.
     * $reports filtre les rapports pris en compte (période, recherche…) ; null = tous.
     *
     * @return array{variantes: array<string, array>, total: array}
     */
    public static function bottleTotals(?\Closure $reports = null): array
    {
        $query = self::query();
        if ($reports) {
            // (pas de when() : il exécuterait la closure sur la requête des lignes)
            $query->whereHas('report', $reports);
        }

        $rows = $query
            ->selectRaw('variante, SUM(bouteilles_produites) as produites, SUM(bouteilles_cassees) as cassees, SUM(bouteilles_etiquetees) as etiquetees')
            ->groupBy('variante')
            ->get()
            ->keyBy('variante');

        $variantes = [];
        foreach (self::VARIANTES as $key => $variante) {
            $row = $rows->get($key);
            $produites = (int) ($row->produites ?? 0);
            $etiquetees = (int) ($row->etiquetees ?? 0);
            $variantes[$key] = [
                'label' => $variante['label'],
                'produites' => $produites,
                'cassees' => (int) ($row->cassees ?? 0),
                'etiquetees' => $etiquetees,
                'non_etiquetees' => max(0, $produites - $etiquetees),
            ];
        }

        $total = [];
        foreach (['produites', 'cassees', 'etiquetees', 'non_etiquetees'] as $col) {
            $total[$col] = array_sum(array_column($variantes, $col));
        }

        return ['variantes' => $variantes, 'total' => $total];
    }

    public function report()
    {
        return $this->belongsTo(JuiceProductionReport::class, 'juice_production_report_id');
    }

    public function getVolumeLitresAttribute(): float
    {
        return self::volumeLitres((int) $this->bouteilles_produites);
    }

    public function getLabelAttribute(): string
    {
        return self::VARIANTES[$this->variante]['label'] ?? ucfirst(str_replace('_', ' ', $this->variante));
    }

    /** Bouteilles produites pas encore étiquetées. */
    public function getBouteillesNonEtiqueteesAttribute(): int
    {
        return max(0, (int) $this->bouteilles_produites - (int) $this->bouteilles_etiquetees);
    }

    /**
     * Matières premières de la variante avec la quantité utilisée.
     *
     * @return array<string, array{label: string, unit: string, value: ?float}>
     */
    public function getIngredientsUtilisesAttribute(): array
    {
        $result = [];
        foreach (self::VARIANTES[$this->variante]['ingredients'] ?? [] as $col) {
            $result[$col] = self::INGREDIENTS[$col] + ['value' => $this->{$col}];
        }

        return $result;
    }

    /**
     * Une ligne du formulaire contient-elle des données ?
     */
    public static function hasData(string $variante, array $data): bool
    {
        $fields = array_merge(
            self::VARIANTES[$variante]['ingredients'] ?? [],
            ['brix', 'bouteilles_produites', 'bouteilles_cassees', 'bouteilles_etiquetees']
        );

        foreach ($fields as $field) {
            if ((float) ($data[$field] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Formate une quantité à la française sans zéros inutiles : 1,5 kg ; 300 g.
     */
    public static function formatQty($value, ?string $unit = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $formatted = number_format((float) $value, 3, ',', ' ');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return $unit ? $formatted . ' ' . $unit : $formatted;
    }
}
