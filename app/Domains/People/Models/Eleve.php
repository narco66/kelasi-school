<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Eleve extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'eleves';

    protected $fillable = [
        'etablissement_id', 'user_id', 'matricule', 'nom', 'prenom', 'sexe',
        'date_naissance', 'lieu_naissance', 'nationalite',
        'adresse', 'geolocalisation', 'photo_path', 'statut',
        'groupe_sanguin', 'allergies', 'handicap', 'notes_medicales',
    ];

    protected $casts = [
        'date_naissance' => 'date',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    public function inscriptionActive(): HasOne
    {
        return $this->hasOne(Inscription::class)->where('statut', 'active')->latest();
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(ParentEleve::class, 'eleve_parent', 'eleve_id', 'parent_id')
            ->withPivot('lien', 'est_principal', 'peut_consulter')
            ->withTimestamps();
    }

    public function parentPrincipal(): HasOne
    {
        return $this->hasOne(EleveParent::class)->where('est_principal', true);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(\App\Domains\Academic\Models\Note::class);
    }

    public function bulletins(): HasMany
    {
        return $this->hasMany(\App\Domains\Academic\Models\Bulletin::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(\App\Domains\People\Models\Absence::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(\App\Domains\People\Models\IncidentDisciplinaire::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}
