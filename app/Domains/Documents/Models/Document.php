<?php

namespace App\Domains\Documents\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    protected $table = 'documents';

    protected $fillable = [
        'etablissement_id', 'type_document_id', 'modele_document_id',
        'numero', 'statut', 'motif_annulation',
        'date_soumission', 'date_validation', 'date_impression', 'date_archivage',
        'pdf_path', 'uid_verification', 'signature_hmac',
        'created_by', 'validated_by', 'printed_by', 'annule_by',
    ];

    protected $casts = [
        'date_soumission' => 'datetime',
        'date_validation' => 'datetime',
        'date_impression' => 'datetime',
        'date_archivage'  => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function typeDocument(): BelongsTo
    {
        return $this->belongsTo(TypeDocument::class);
    }

    public function modeleDocument(): BelongsTo
    {
        return $this->belongsTo(ModeleDocument::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function annuleBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annule_by');
    }

    public function cibles(): HasMany
    {
        return $this->hasMany(DocumentCible::class);
    }

    public function champs(): HasMany
    {
        return $this->hasMany(DocumentChamp::class);
    }

    public function historique(): HasMany
    {
        return $this->hasMany(DocumentHistorique::class)->orderByDesc('created_at');
    }

    // ── Spécialisations ───────────────────────────────────────────────────────

    public function billetMouvement(): HasOne
    {
        return $this->hasOne(BilletMouvement::class);
    }

    public function attestationInscription(): HasOne
    {
        return $this->hasOne(AttestationInscription::class);
    }

    public function attestationEmploi(): HasOne
    {
        return $this->hasOne(AttestationEmploi::class);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isAnnulable(): bool
    {
        return !in_array($this->statut, ['archive', 'annule']);
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            'brouillon' => 'Brouillon',
            'soumis'    => 'Soumis',
            'valide'    => 'Validé',
            'imprime'   => 'Imprimé',
            'archive'   => 'Archivé',
            'annule'    => 'Annulé',
            default     => $this->statut,
        };
    }
}
