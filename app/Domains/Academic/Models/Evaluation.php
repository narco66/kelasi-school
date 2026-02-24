<?php

namespace App\Domains\Academic\Models;

use App\Domains\Core\Models\Classe;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    protected $table = 'evaluations';

    protected $fillable = [
        'classe_id', 'matiere_id', 'periode_id', 'type_evaluation_id',
        'libelle', 'date_eval', 'bareme', 'statut',
        'user_createur_id', 'user_validateur_id', 'date_validation',
    ];

    protected $casts = [
        'date_eval'       => 'date',
        'date_validation' => 'datetime',
        'bareme'          => 'decimal:2',
    ];

    // Expose computed flags as JSON attributes for Vue/Inertia
    protected $appends = ['is_locked', 'is_editable'];

    public function getIsLockedAttribute(): bool
    {
        return $this->statut === 'verrouille';
    }

    public function getIsEditableAttribute(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function typeEvaluation(): BelongsTo
    {
        return $this->belongsTo(TypeEvaluation::class);
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_createur_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_validateur_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    // Keep the PHP method for use in controllers
    public function isLocked(): bool
    {
        return $this->statut === 'verrouille';
    }
}
