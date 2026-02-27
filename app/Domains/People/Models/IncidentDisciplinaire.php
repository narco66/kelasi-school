<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\Classe;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentDisciplinaire extends Model
{
    protected $table = 'incidents_disciplinaires';

    protected $fillable = [
        'eleve_id', 'classe_id', 'date_incident',
        'description', 'gravite', 'mesure', 'parent_notifie', 'user_saisie_id',
    ];

    protected $casts = [
        'date_incident'  => 'date',
        'parent_notifie' => 'boolean',
    ];

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function userSaisie(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_saisie_id');
    }
}
