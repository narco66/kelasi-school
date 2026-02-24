<?php

namespace App\Domains\Academic\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoteAuditLog extends Model
{
    protected $table = 'note_audit_logs';

    protected $fillable = [
        'note_id', 'user_id', 'ancienne_valeur', 'nouvelle_valeur',
        'ancienne_absence', 'nouvelle_absence', 'justification', 'ip',
    ];

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
