<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enseignant extends Model
{
    protected $table = 'enseignants';

    protected $fillable = [
        'user_id', 'etablissement_id',
        'matricule', 'specialite', 'diplome',
        'type_contrat', 'charge_horaire_max', 'date_embauche',
    ];

    protected $casts = [
        'date_embauche'      => 'date',
        'charge_horaire_max' => 'decimal:1',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }
}
