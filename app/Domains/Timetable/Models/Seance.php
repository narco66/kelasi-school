<?php

namespace App\Domains\Timetable\Models;

use App\Domains\Academic\Models\Matiere;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Salle;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Seance extends Model
{
    protected $table = 'seances';

    protected $fillable = [
        'classe_id', 'matiere_id', 'user_enseignant_id', 'salle_id',
        'creneau_id', 'date_effective', 'statut', 'version',
        'user_createur_id', 'user_validateur_id',
    ];

    protected $casts = [
        'date_effective' => 'date',
        'version'        => 'integer',
    ];

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_enseignant_id');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function creneau(): BelongsTo
    {
        return $this->belongsTo(CreneauHoraire::class, 'creneau_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_createur_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_validateur_id');
    }
}
