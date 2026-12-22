<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pesée de rebuts de pelage rattachée à un lot d'arrivage.
 */
class PeelingWaste extends Model
{
    /** Nombre de cases de la fiche de saisie (même structure que le bon d'arrivage : 4 groupes de 50). */
    public const NB_CASES = 200;

    protected $fillable = [
        'arrivage_id',
        'date_pelage',
        'poids_kg',
        'observation',
        'user_id',
    ];

    protected $casts = [
        'date_pelage' => 'date',
        'poids_kg' => 'float',
    ];

    public function arrivage()
    {
        return $this->belongsTo(Arrivage::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
