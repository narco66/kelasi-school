<?php

namespace App\Services;

use App\Domains\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditTrailService
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(
        string $action,
        Model|string|null $subject = null,
        ?array $old = null,
        ?array $new = null,
        ?string $justification = null
    ): AuditLog {
        [$type, $id] = $this->resolveSubject($subject);

        return AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'objet_type' => $type,
            'objet_id' => $id,
            'ancienne_valeur' => $old,
            'nouvelle_valeur' => $new,
            'ip' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'justification' => $justification,
            'date_action' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $before
     */
    public function logModelChange(string $action, Model $model, ?array $before = null, ?string $justification = null): AuditLog
    {
        return $this->log($action, $model, $before, $model->fresh()?->toArray() ?? $model->toArray(), $justification);
    }

    /**
     * @return array{0: string|null, 1: int|null}
     */
    private function resolveSubject(Model|string|null $subject): array
    {
        if ($subject instanceof Model) {
            return [class_basename($subject), (int) $subject->getKey()];
        }

        if (is_string($subject)) {
            return [$subject, null];
        }

        return [null, null];
    }
}
