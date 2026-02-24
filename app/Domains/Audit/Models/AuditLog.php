<?php

namespace App\Domains\Audit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id', 'action', 'objet_type', 'objet_id',
        'ancienne_valeur', 'nouvelle_valeur', 'ip', 'user_agent',
        'justification', 'date_action',
    ];

    protected $casts = [
        'ancienne_valeur' => 'array',
        'nouvelle_valeur' => 'array',
        'date_action'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $action,
        string $objetType = null,
        int $objetId = null,
        array $ancienneValeur = null,
        array $nouvelleValeur = null,
        string $justification = null
    ): self {
        return self::create([
            'user_id'         => auth()->id(),
            'action'          => $action,
            'objet_type'      => $objetType,
            'objet_id'        => $objetId,
            'ancienne_valeur' => $ancienneValeur,
            'nouvelle_valeur' => $nouvelleValeur,
            'ip'              => request()->ip(),
            'user_agent'      => request()->userAgent(),
            'justification'   => $justification,
            'date_action'     => now(),
        ]);
    }
}
