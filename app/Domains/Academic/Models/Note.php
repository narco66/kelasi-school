<?php

namespace App\Domains\Academic\Models;

use App\Domains\People\Models\Eleve;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Note extends Model
{
    protected $table = 'notes';

    protected $fillable = [
        'evaluation_id', 'eleve_id', 'valeur', 'code_absence', 'appreciation', 'est_rattrapage',
    ];

    protected $casts = [
        'valeur'         => 'decimal:2',
        'est_rattrapage' => 'boolean',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(NoteAuditLog::class);
    }

    public function isAbsent(): bool
    {
        return in_array($this->code_absence, ['ABS', 'EXC', 'NE']);
    }

    public function getValeurEffectiveAttribute(): float
    {
        return $this->isAbsent() ? 0.0 : (float) ($this->valeur ?? 0);
    }
}
