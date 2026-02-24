<?php

namespace App\Domains\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Cycle extends Model
{
    use HasFactory;

    protected $table = 'cycles';

    protected $fillable = ['etablissement_id', 'libelle', 'ordre'];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function niveaux(): HasMany
    {
        return $this->hasMany(Niveau::class)->orderBy('ordre');
    }

    public function matieres(): HasMany
    {
        return $this->hasMany(\App\Domains\Academic\Models\Matiere::class);
    }
}
