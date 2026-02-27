<?php

namespace App\Domains\Documents\Models;

use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Enseignant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentCible extends Model
{
    protected $table = 'document_cibles';

    protected $fillable = [
        'document_id', 'cible_type', 'eleve_id', 'enseignant_id', 'externe_nom', 'externe_info',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }
}
