<?php

namespace App\Domains\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $table = 'paiements';

    protected $fillable = [
        'facture_id', 'date_paiement', 'montant', 'mode',
        'reference_externe', 'numero_recu', 'statut', 'notes', 'user_encaisseur_id',
    ];

    protected $casts = [
        'date_paiement' => 'date',
        'montant'       => 'decimal:2',
    ];

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function encaisseur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_encaisseur_id');
    }
}
