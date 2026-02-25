<?php

namespace App\Domains\Finance\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Etablissement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Caisse extends Model
{
    protected $table = 'caisses';

    protected $fillable = [
        'etablissement_id', 'annee_scolaire_id', 'date_ouverture', 'montant_ouverture',
        'date_fermeture', 'montant_fermeture', 'statut', 'notes',
        'user_ouvreur_id', 'user_fermeur_id',
    ];

    protected $casts = [
        'date_ouverture'    => 'date',
        'date_fermeture'    => 'date',
        'montant_ouverture' => 'decimal:2',
        'montant_fermeture' => 'decimal:2',
    ];

    public function etablissement(): BelongsTo
    {
        return $this->belongsTo(Etablissement::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function ouvreur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_ouvreur_id');
    }

    public function fermeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_fermeur_id');
    }
}
