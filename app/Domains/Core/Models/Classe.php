<?php

namespace App\Domains\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classe extends Model
{
    use HasFactory;

    protected $table = 'classes';

    protected $fillable = [
        'etablissement_id', 'annee_scolaire_id', 'niveau_id',
        'libelle', 'capacite', 'prof_principal_user_id',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    public function profPrincipal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prof_principal_user_id');
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(\App\Domains\People\Models\Inscription::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(\App\Domains\Academic\Models\AffectationEnseignant::class);
    }

    public function getEffectifAttribute(): int
    {
        return $this->inscriptions()->where('statut', 'active')->count();
    }
}
