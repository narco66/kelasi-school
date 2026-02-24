<?php

namespace App\Domains\People\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscription extends Model
{
    use HasFactory;

    protected $table = 'inscriptions';

    protected $fillable = [
        'eleve_id', 'classe_id', 'annee_scolaire_id',
        'date_inscription', 'statut', 'numero_ordre', 'observations', 'user_id',
    ];

    protected $casts = [
        'date_inscription' => 'date',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
