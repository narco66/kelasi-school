<?php

namespace App\Policies;

use App\Domains\Finance\Models\Caisse;
use App\Models\User;

class CaissePolicy extends TenantPermissionPolicy
{
    public function open(User $user): bool
    {
        return $user->can('caisse.ouvrir');
    }

    public function close(User $user, Caisse $caisse): bool
    {
        return $this->sameTenant($user, $caisse) && $user->can('caisse.fermer');
    }

    public function report(User $user, Caisse $caisse): bool
    {
        return $this->sameTenant($user, $caisse) && $user->can('caisse.view');
    }
}
