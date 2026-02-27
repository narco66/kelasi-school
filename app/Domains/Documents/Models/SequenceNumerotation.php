<?php

namespace App\Domains\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SequenceNumerotation extends Model
{
    protected $table = 'sequence_numerotations';

    protected $fillable = [
        'etablissement_id', 'type_document_id', 'annee_scolaire_id',
        'prefixe', 'format', 'compteur', 'actif',
    ];

    protected $casts = [
        'compteur' => 'integer',
        'actif'    => 'boolean',
    ];

    public function typeDocument(): BelongsTo
    {
        return $this->belongsTo(TypeDocument::class);
    }
}
