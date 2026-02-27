<?php

namespace App\Domains\Documents\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttestationInscription extends Model
{
    protected $table = 'attestations_inscription';

    protected $fillable = [
        'document_id', 'eleve_id', 'classe_id', 'annee_scolaire_id',
        'date_inscription', 'observation', 'blocage_impaye',
    ];

    protected $casts = [
        'date_inscription' => 'date',
        'blocage_impaye'   => 'boolean',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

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
}
