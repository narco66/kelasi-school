<?php

namespace App\Http\Controllers;

use App\Services\AuditTrailService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    use AuthorizesRequests;

    protected function auditTrail(): AuditTrailService
    {
        return app(AuditTrailService::class);
    }

    protected function auditAction(
        string $action,
        Model|string|null $subject = null,
        ?array $old = null,
        ?array $new = null,
        ?string $justification = null
    ): void {
        $this->auditTrail()->log($action, $subject, $old, $new, $justification);
    }
}
