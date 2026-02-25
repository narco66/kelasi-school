<?php

namespace App\Domains\Comms\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_dest_id', 'canal', 'titre', 'message',
        'statut', 'retries', 'date_envoi', 'date_lecture',
        'objet_type', 'objet_id',
    ];

    protected $casts = [
        'date_envoi'   => 'datetime',
        'date_lecture' => 'datetime',
    ];

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeInApp(Builder $query): Builder
    {
        return $query->where('canal', 'inapp');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereIn('statut', ['queued', 'sent']);
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_dest_id');
    }
}
