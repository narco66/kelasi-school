<?php

namespace App\Domains\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Etablissement extends Model
{
    use HasFactory;

    protected $table = 'etablissements';

    protected $fillable = [
        'nom', 'sigle', 'logo_path', 'adresse', 'ville', 'pays',
        'telephone', 'email', 'devise', 'langue',
        'signataire_direction', 'signataire_titre', 'statut',
    ];

    public function anneesScolaires(): HasMany
    {
        return $this->hasMany(AnneeScolaire::class);
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(Cycle::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function salles(): HasMany
    {
        return $this->hasMany(Salle::class);
    }

    public function getAnneeActiveAttribute(): ?AnneeScolaire
    {
        return $this->anneesScolaires()->where('statut', 'active')->first();
    }
}
