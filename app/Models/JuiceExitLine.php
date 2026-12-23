<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JuiceExitLine extends Model
{
    protected $fillable = [
        'juice_exit_id',
        'variante',
        'quantite',
    ];

    protected $casts = [
        'quantite' => 'integer',
    ];

    public function exit()
    {
        return $this->belongsTo(JuiceExit::class, 'juice_exit_id');
    }

    public function getLabelAttribute(): string
    {
        return JuiceProductionLine::VARIANTES[$this->variante]['label'] ?? ucfirst(str_replace('_', ' ', $this->variante));
    }

    /** Désignation imprimée sur le bon : « Jus Ananas Bissap (bouteille 330 ml) ». */
    public function getDesignationAttribute(): string
    {
        return $this->label . ' (bouteille ' . JuiceProductionLine::BOUTEILLE_ML . ' ml)';
    }

    public function getVolumeLitresAttribute(): float
    {
        return JuiceProductionLine::volumeLitres($this->quantite);
    }
}
