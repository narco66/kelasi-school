<?php

namespace App\Domains\Documents\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModeleDocument extends Model
{
    protected $table = 'modele_documents';

    protected $fillable = [
        'type_document_id', 'version', 'template_path', 'actif', 'description', 'date_activation', 'user_id',
    ];

    protected $casts = [
        'actif'           => 'boolean',
        'date_activation' => 'date',
    ];

    public function typeDocument(): BelongsTo
    {
        return $this->belongsTo(TypeDocument::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
