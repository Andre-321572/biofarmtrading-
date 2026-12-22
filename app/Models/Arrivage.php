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
     * Charge le poids total et le fruit de l'arrivage sans charger tous les détails.
     */
    public function scopeWithLotSummary($query)
    {
        return $query->select('arrivages.*')
            ->withSum('details', 'poids')
            ->addSelect([
                'first_fruit' => ArrivageDetail::select('fruit')
                    ->whereColumn('arrivage_id', 'arrivages.id')->orderBy('id')->limit(1),
                'first_variete' => ArrivageDetail::select('variete')
                    ->whereColumn('arrivage_id', 'arrivages.id')->orderBy('id')->limit(1),
            ]);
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
     * Retrouve l'arrivage correspondant à un N° de lot (N° de bon), ou null.
     */
    public static function findByLotNumber(?string $lot): ?self
    {
        $key = self::normalizeLotNumber($lot);
        if ($key === '') {
            return null;
        }

        // 1) N° de bon personnalisé
        $customId = self::whereNotNull('custom_bon_ref')->where('custom_bon_ref', '!=', '')
            ->get(['id', 'custom_bon_ref'])
            ->first(fn ($a) => self::normalizeLotNumber($a->custom_bon_ref) === $key)?->id;

        if ($customId) {
            return self::withLotSummary()->find($customId);
        }

        // 2) N° de bon automatique : NNN/FRUIT/AAAA (NNN = id de l'arrivage)
        if (preg_match('/^(\d+)\//', $key, $m)) {
            $arrivage = self::withLotSummary()->find((int) $m[1]);
            if ($arrivage && self::normalizeLotNumber($arrivage->bon_ref) === $key) {
                return $arrivage;
            }
        }

        return null;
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
            'date' => optional($a->date_arrivage)->format('d/m/Y'),
            'fruit' => self::fruitLabelFor($a->first_fruit, $a->first_variete),
            'total' => round((float) $a->total_general, 2),
        ])->values();
    }
}
