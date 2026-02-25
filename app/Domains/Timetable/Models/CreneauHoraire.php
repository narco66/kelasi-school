<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Etablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreneauHoraire extends Model
{
    protected $table = 'creneaux_horaires';

    protected $fillable = [
        'etablissement_id', 'annee_scolaire_id',
        'jour_semaine', 'heure_debut', 'heure_fin', 'libelle',
    ];

    protected $casts = [
        'jour_semaine' => 'integer',
    ];

    protected $appends = ['jour_libelle', 'display_libelle'];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'creneau_id');
    }

    public function getJourLibelleAttribute(): string
    {
        return [
            1 => 'Lundi',
            2 => 'Mardi',
            3 => 'Mercredi',
            4 => 'Jeudi',
            5 => 'Vendredi',
            6 => 'Samedi',
        ][$this->jour_semaine] ?? '—';
    }

    public function getDisplayLibelleAttribute(): string
    {
        if ($this->libelle) {
            return $this->libelle;
        }
        $debut = substr($this->heure_debut, 0, 5);
        $fin   = substr($this->heure_fin, 0, 5);
        return "{$debut}–{$fin}";
    }
}
