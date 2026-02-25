<?php

namespace App\Domains\Finance\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facture extends Model
{
    protected $table = 'factures';

    protected $fillable = [
        'eleve_id', 'inscription_id', 'annee_scolaire_id', 'reference',
        'date_emission', 'date_echeance', 'montant_total', 'montant_remise',
        'montant_du', 'montant_paye', 'statut', 'notes', 'user_id',
    ];

    protected $casts = [
        'date_emission'  => 'date',
        'date_echeance'  => 'date',
        'montant_total'  => 'decimal:2',
        'montant_remise' => 'decimal:2',
        'montant_du'     => 'decimal:2',
        'montant_paye'   => 'decimal:2',
    ];

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Tous les paiements (valides ET annulés) — pour l'affichage */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /** Uniquement les paiements valides — pour les calculs */
    public function paiementsValides(): HasMany
    {
        return $this->hasMany(Paiement::class)->where('statut', 'valide');
    }

    public function getSoldeAttribute(): float
    {
        return (float) ($this->montant_du - $this->montant_paye);
    }
}
