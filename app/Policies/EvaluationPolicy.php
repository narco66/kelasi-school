<?php

namespace App\Policies;

use App\Domains\Academic\Models\Evaluation;
use App\Models\User;

class EvaluationPolicy extends TenantPermissionPolicy
{
    public function enterNotes(User $user, Evaluation $evaluation): bool
    {
        return $this->sameTenant($user, $evaluation) && $user->can('notes.saisir');
    }
}
