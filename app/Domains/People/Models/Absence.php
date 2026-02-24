<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    protected $table = 'absences';

    protected $fillable = [
        'eleve_id', 'classe_id', 'annee_scolaire_id',
        'date_absence', 'type', 'motif', 'justifiee', 'justificatif_path', 'user_saisie_id',
    ];

    protected $casts = [
        'date_absence' => 'date',
        'justifiee'    => 'boolean',
    ];

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function userSaisie(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_saisie_id');
    }
}
