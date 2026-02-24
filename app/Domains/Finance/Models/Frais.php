<?php

namespace App\Domains\Finance\Models;

use App\Domains\Core\Models\Etablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Frais extends Model
{
    protected $table = 'frais';

    protected $fillable = [
        'etablissement_id', 'code', 'libelle', 'periodicite',
        'montant_defaut', 'obligatoire', 'compte_comptable',
    ];

    protected $casts = [
        'obligatoire'    => 'boolean',
        'montant_defaut' => 'decimal:2',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function tarifications(): HasMany
    {
        return $this->hasMany(TarificationFrais::class);
    }
}
