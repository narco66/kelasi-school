<?php

namespace App\Domains\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeDocument extends Model
{
    protected $table = 'type_documents';

    protected $fillable = [
        'etablissement_id', 'code', 'libelle', 'cible',
        'workflow_actif', 'qr_verification', 'delai_validation_h', 'couleur', 'actif',
    ];

    protected $casts = [
        'workflow_actif'    => 'boolean',
        'qr_verification'   => 'boolean',
        'actif'             => 'boolean',
        'delai_validation_h'=> 'integer',
    ];

    public function modeles(): HasMany
    {
        return $this->hasMany(ModeleDocument::class);
    }

    public function modeleActif(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ModeleDocument::class)->where('actif', true)->latest();
    }

    public function sequences(): HasMany
    {
        return $this->hasMany(SequenceNumerotation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
