<?php

namespace App\Domains\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnneeScolaire extends Model
{
    use HasFactory;

    protected $table = 'annees_scolaires';

    protected $fillable = [
        'etablissement_id', 'code', 'date_debut', 'date_fin', 'statut',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin'   => 'date',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(\App\Domains\Academic\Models\Periode::class);
    }

    public function scopeActive($query)
    {
        return $query->where('statut', 'active');
    }

    public function isActive(): bool
    {
        return $this->statut === 'active';
    }
}
