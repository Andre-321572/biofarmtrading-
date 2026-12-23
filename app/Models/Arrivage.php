<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Arrivage extends Model
{
    protected $fillable = [
        'custom_bon_ref',
        'chauffeur',
        'matricule_camion',
        'date_arrivage',
        'zone_provenance',
        'ph',
        'brix',
        'user_id'
    ];

    protected $casts = [
        'date_arrivage' => 'date',
    ];

    public function details()
    {
        return $this->hasMany(ArrivageDetail::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesées de rebuts de pelage de ce lot (saisies par le service Arrivage).
     */
    public function peelingWastes()
    {
        return $this->hasMany(PeelingWaste::class)->orderBy('date_pelage')->orderBy('id');
    }

    // Calculs des totaux - SÉPARÉS PAR TYPE
    public function getTotalAnanasCayenneAttribute()
    {
        return $this->details()
            ->where('fruit', 'ananas')
            ->where('variete', 'cayenne_lisse')
            ->sum('poids');
    }

    public function getTotalAnanasBrazaAttribute()
    {
        return $this->details()
            ->where('fruit', 'ananas')
            ->where('variete', 'braza')
            ->sum('poids');
    }

    // Total de TOUS les ananas (Cayenne + Braza)
    public function getTotalAnanasAttribute()
    {
        return $this->total_ananas_cayenne + $this->total_ananas_braza;
    }

    // Total des papayes - SÉPARÉ
    public function getTotalPapayeAttribute()
    {
        return $this->details()
            ->where('fruit', 'papaye')
            ->sum('poids');
    }

    public function getFruitLabelAttribute()
    {
        $firstDetail = $this->details()->first();
        if (!$firstDetail) return '-';

        return self::fruitLabelFor($firstDetail->fruit, $firstDetail->variete);
    }

    public static function fruitLabelFor(?string $fruit, ?string $variete): string
    {
        if (!$fruit) return '-';

        if ($fruit === 'ananas') {
            return 'Ananas ' . ($variete === 'braza' ? 'Braza' : 'Cayenne');
        }

        return ucfirst($fruit);
    }

    public function getBonRefAttribute()
    {
        if ($this->custom_bon_ref) {
            return $this->custom_bon_ref;
        }

        // Fruit pré-chargé par le scope withLotSummary() (évite de charger tous les détails)
        $fruit = array_key_exists('first_fruit', $this->attributes)
            ? $this->attributes['first_fruit']
            : optional($this->details->first())->fruit;
        $fruit_c = $fruit ? strtoupper($fruit) : 'DIV';
        
        if (str_contains($fruit_c, 'ANANAS')) $fruit_c = 'ANAS';
        elseif (str_contains($fruit_c, 'PAPAYE')) $fruit_c = 'PAP';
        elseif (str_contains($fruit_c, 'BANANE')) $fruit_c = 'BAN';
        elseif (str_contains($fruit_c, 'MANGUE')) $fruit_c = 'MAN';
        else $fruit_c = substr($fruit_c, 0, 3);
        
        $year = $this->date_arrivage ? $this->date_arrivage->format('Y') : date('Y');
        
        return str_pad($this->id, 3, '0', STR_PAD_LEFT) . '/' . $fruit_c . '/' . $year;
    }

    // Total général (pour information)
    public function getTotalGeneralAttribute()
    {
        // Somme pré-calculée par withSum('details', 'poids') si disponible
        if (array_key_exists('details_sum_poids', $this->attributes)) {
            return (float) $this->attributes['details_sum_poids'];
        }

        return $this->details()->sum('poids');
    }

    /*
    |--------------------------------------------------------------------------
    | Lien avec les lots du Rapport Journalier de Production
    |--------------------------------------------------------------------------
    | Le N° de lot saisi par le Responsable Production correspond au N° de bon
    | de l'arrivage (ex: 287/ANAS/2026).
    */

    /**
     * Charge le poids total, le total des rebuts de pelage (rebuts_kg) et le fruit
     * de l'arrivage sans charger tous les détails.
     */
    public function scopeWithLotSummary($query)
    {
        return $query->select('arrivages.*')
            ->withSum('details', 'poids')
            ->withSum('peelingWastes as rebuts_kg', 'poids_kg')
            ->addSelect([
                'first_fruit' => ArrivageDetail::select('fruit')
                    ->whereColumn('arrivage_id', 'arrivages.id')->orderBy('id')->limit(1),
                'first_variete' => ArrivageDetail::select('variete')
                    ->whereColumn('arrivage_id', 'arrivages.id')->orderBy('id')->limit(1),
            ]);
    }

    /**
     * Poids total des rebuts de pelage du lot (kg), toutes dates de pelage confondues.
     * Utilise le total préchargé (withLotSummary / withSum « rebuts_kg ») s'il est disponible.
     */
    public function getRebutsPelageKgAttribute(): float
    {
        if (array_key_exists('rebuts_kg', $this->attributes)) {
            return round((float) $this->attributes['rebuts_kg'], 2);
        }

        return round((float) PeelingWaste::where('arrivage_id', $this->id)->sum('poids_kg'), 2);
    }

    /**
     * Normalise un N° de lot pour la comparaison :
     * "Lot N° 287 / anas / 2026" => "287/ANAS/2026".
     * Toute modification ici doit être reproduite dans normalizeLot() côté JS
     * (formulaires create/edit du rapport de production).
     */
    public static function normalizeLotNumber(?string $value): string
    {
        $v = mb_strtoupper(trim((string) $value));
        $v = preg_replace('/^(LOT\s*)?((N[°º]|NO\.)\s*)?[:#\-]?\s*/u', '', $v);
        $v = preg_replace('/\s+/u', '', $v);

        return preg_replace('/^0+(\d)/', '$1', $v);
    }

    /**
     * Décompose un N° de lot en numéro de bon, code fruit et année.
     * Ex. « Lot 395/ANA/2026 » => [395, 'ANA', 2026] ; « 286/ANA » => [286, 'ANA', null].
     * Même règle que parseLot() côté JavaScript (rapport journalier de production).
     */
    public static function parseLotNumber(?string $value): ?array
    {
        $key = self::normalizeLotNumber($value);
        if (!preg_match('~^(\d+)(?:[/.\-]?([A-Z]+))?(?:[/.\-]?(\d{4}|\d{2}))?[/.\-]?$~', $key, $m)) {
            return null;
        }

        $year = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;
        if ($year !== null && $year < 100) {
            $year += 2000;
        }

        return ['num' => (int) $m[1], 'code' => $m[2] ?? '', 'year' => $year];
    }

    /**
     * Deux N° de lot désignent-ils le même bon ? Même numéro, code fruit compatible
     * (comparé sur 3 lettres : ANA = ANAS) et même année quand elle est indiquée des deux côtés.
     */
    public static function lotPartsMatch(array $saisi, array $bon): bool
    {
        if ($saisi['num'] !== $bon['num']) {
            return false;
        }
        if ($saisi['code'] !== '' && $bon['code'] !== '') {
            $n = min(3, strlen($saisi['code']), strlen($bon['code']));
            if (strncmp($saisi['code'], $bon['code'], $n) !== 0) {
                return false;
            }
        }

        return $saisi['year'] === null || $bon['year'] === null || $saisi['year'] === $bon['year'];
    }

    /**
     * Retrouve l'arrivage correspondant à un N° de lot (N° de bon), ou null.
     * Correspondance exacte d'abord, puis tolérante (« Lot 395/ANA » trouve le bon 395/ANAS/2026).
     * $dateMax : ignore les arrivages postérieurs à cette date (ex. date du rapport de production).
     */
    public static function findByLotNumber(?string $lot, ?string $dateMax = null): ?self
    {
        $key = self::normalizeLotNumber($lot);
        if ($key === '') {
            return null;
        }
        $dateOk = fn ($a) => $dateMax === null || !$a->date_arrivage
            || $a->date_arrivage->toDateString() <= substr($dateMax, 0, 10);

        $customs = self::whereNotNull('custom_bon_ref')->where('custom_bon_ref', '!=', '')
            ->get(['id', 'custom_bon_ref', 'date_arrivage']);

        // 1) Correspondance exacte : N° de bon personnalisé
        $exact = $customs->first(fn ($a) => self::normalizeLotNumber($a->custom_bon_ref) === $key && $dateOk($a));
        if ($exact) {
            return self::withLotSummary()->find($exact->id);
        }

        // 2) Correspondance exacte : N° de bon automatique NNN/FRUIT/AAAA (NNN = id de l'arrivage)
        $parts = self::parseLotNumber($lot);
        $auto = $parts ? self::withLotSummary()->find($parts['num']) : null;
        if ($auto && $auto->custom_bon_ref) {
            $auto = null; // ce bon est affiché sous son N° personnalisé
        }
        if ($auto && $dateOk($auto) && self::normalizeLotNumber($auto->bon_ref) === $key) {
            return $auto;
        }
        if (!$parts) {
            return null;
        }

        // 3) Correspondance tolérante (code fruit abrégé, année absente...) : le bon le plus récent
        $candidats = $customs->filter(function ($a) use ($parts, $dateOk) {
            $bon = self::parseLotNumber($a->custom_bon_ref);
            return $bon && self::lotPartsMatch($parts, $bon) && $dateOk($a);
        });
        if ($auto && $dateOk($auto) && ($bon = self::parseLotNumber($auto->bon_ref)) && self::lotPartsMatch($parts, $bon)) {
            $candidats->push($auto);
        }

        $best = $candidats
            ->sortByDesc(fn ($a) => optional($a->date_arrivage)->format('Ymd') . str_pad((string) $a->id, 10, '0', STR_PAD_LEFT))
            ->first();

        return $best ? self::withLotSummary()->find($best->id) : null;
    }

    /**
     * Liste des arrivages proposés comme N° de lot dans le rapport de production.
     */
    public static function lotOptions(array $includeIds = [], int $limit = 500)
    {
        $arrivages = self::withLotSummary()
            ->orderByDesc('date_arrivage')->orderByDesc('id')
            ->limit($limit)->get();

        $missingIds = array_diff(array_filter($includeIds), $arrivages->pluck('id')->all());
        if ($missingIds) {
            $arrivages = $arrivages->concat(self::withLotSummary()->whereIn('id', $missingIds)->get());
        }

        return $arrivages->map(fn ($a) => [
            'id' => $a->id,
            'ref' => $a->bon_ref,
            'key' => self::normalizeLotNumber($a->bon_ref),
            // Numéro / code fruit / année du bon : correspondance tolérante côté JavaScript
            'parts' => self::parseLotNumber($a->bon_ref),
            'date' => optional($a->date_arrivage)->format('d/m/Y'),
            'date_iso' => optional($a->date_arrivage)->toDateString(),
            'fruit' => self::fruitLabelFor($a->first_fruit, $a->first_variete),
            'total' => round((float) $a->total_general, 2),
            // Total des rebuts de pelage déjà saisis pour ce lot
            'rebuts' => $a->rebuts_pelage_kg,
        ])->values();
    }
}
