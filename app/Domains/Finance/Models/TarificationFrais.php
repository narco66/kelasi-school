<?php

namespace App\Domains\Finance\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Niveau;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarificationFrais extends Model
{
    protected $table = 'tarification_frais';

    protected $fillable = [
        'frais_id',
        'annee_scolaire_id',
        'niveau_id',
        'classe_id',
        'montant',
        'obligatoire',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'obligatoire' => 'boolean',
    ];

    public function frais(): BelongsTo
    {
        return $this->belongsTo(Frais::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }
}
