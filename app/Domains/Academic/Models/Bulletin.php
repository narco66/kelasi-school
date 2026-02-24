<?php

namespace App\Domains\Academic\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bulletin extends Model
{
    protected $table = 'bulletins';

    protected $fillable = [
        'eleve_id', 'classe_id', 'annee_scolaire_id', 'periode_id', 'type',
        'moyenne_generale', 'rang_general', 'effectif_classe',
        'moyenne_classe_min', 'moyenne_classe_max', 'moyenne_classe_moy',
        'appreciation_generale', 'appreciation_direction',
        'statut', 'user_validateur_id', 'code_verification', 'hash_signature', 'date_generation',
    ];

    protected $casts = [
        'moyenne_generale'   => 'decimal:2',
        'moyenne_classe_min' => 'decimal:2',
        'moyenne_classe_max' => 'decimal:2',
        'moyenne_classe_moy' => 'decimal:2',
        'date_generation'    => 'datetime',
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

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_validateur_id');
    }

    public function decision(): HasOne
    {
        return $this->hasOne(DecisionAnnuelle::class);
    }

    public function isLocked(): bool
    {
        return $this->statut === 'verrouille';
    }
}
