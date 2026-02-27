<?php

namespace App\Domains\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentChamp extends Model
{
    protected $table = 'document_champs';

    protected $fillable = [
        'document_id', 'cle', 'valeur_texte', 'valeur_date', 'valeur_decimal',
    ];

    protected $casts = [
        'valeur_date'    => 'date',
        'valeur_decimal' => 'decimal:2',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
