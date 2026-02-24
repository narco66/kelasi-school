<?php

namespace App\Domains\Academic\Models;

use App\Domains\Core\Models\Etablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeEvaluation extends Model
{
    protected $table = 'type_evaluations';

    protected $fillable = [
        'etablissement_id', 'libelle', 'bareme_defaut', 'poids', 'nb_min_par_periode',
    ];

    protected $casts = [
        'bareme_defaut'      => 'decimal:2',
        'poids'              => 'decimal:4',
        'nb_min_par_periode' => 'integer',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}
