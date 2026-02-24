<?php

namespace App\Domains\Academic\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Niveau;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoefficientMatiere extends Model
{
    protected $table = 'coefficient_matieres';

    protected $fillable = [
        'matiere_id', 'annee_scolaire_id', 'niveau_id', 'classe_id',
        'coefficient', 'obligatoire',
    ];

    protected $casts = [
        'obligatoire'  => 'boolean',
        'coefficient'  => 'decimal:2',
    ];

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }
}
