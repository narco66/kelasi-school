<?php

namespace App\Domains\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Domains\Core\Models\Etablissement;

class SignataireParam extends Model
{
    protected $table = 'signataire_params';

    protected $fillable = [
        'etablissement_id', 'code', 'nom_affiche', 'fonction_affichee',
        'signature_image_path', 'cachet_image_path', 'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }
}
