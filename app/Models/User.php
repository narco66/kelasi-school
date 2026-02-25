<?php

namespace App\Models;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Core\Models\Etablissement;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Enseignant;
use App\Domains\People\Models\ParentEleve;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'etablissement_id',
        'nom',
        'prenom',
        'email',
        'telephone',
        'password',
        'statut',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function enseignant(): HasOne
    {
        return $this->hasOne(Enseignant::class);
    }

    public function parentEleve(): HasOne
    {
        return $this->hasOne(ParentEleve::class);
    }

    public function eleve(): HasOne
    {
        return $this->hasOne(Eleve::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(AffectationEnseignant::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}
