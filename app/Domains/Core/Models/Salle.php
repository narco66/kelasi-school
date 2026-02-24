<?php

namespace App\Domains\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    use HasFactory;

    protected $table = 'salles';

    protected $fillable = [
        'etablissement_id', 'code', 'libelle', 'type_salle', 'capacite', 'disponible',
    ];

    protected $casts = [
        'disponible' => 'boolean',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function seances(): HasMany
    {
        return $this->hasMany(\App\Domains\Timetable\Models\Seance::class);
    }
}
