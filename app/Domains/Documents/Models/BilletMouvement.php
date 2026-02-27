<?php

namespace App\Domains\Documents\Models;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BilletMouvement extends Model
{
    protected $table = 'billet_mouvements';

    protected $fillable = [
        'document_id', 'eleve_id', 'classe_id', 'annee_scolaire_id',
        'type_mouvement', 'date_heure_depart', 'date_heure_retour',
        'motif', 'autorise_par', 'accompagnant',
    ];

    protected $casts = [
        'date_heure_depart' => 'datetime',
        'date_heure_retour' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }
}
