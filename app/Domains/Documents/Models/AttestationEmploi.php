<?php

namespace App\Domains\Documents\Models;

use App\Domains\People\Models\Enseignant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttestationEmploi extends Model
{
    protected $table = 'attestations_emploi';

    protected $fillable = [
        'document_id', 'enseignant_id',
        'periode_debut', 'periode_fin', 'fonction', 'discipline', 'type_contrat',
    ];

    protected $casts = [
        'periode_debut' => 'date',
        'periode_fin'   => 'date',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }
}
