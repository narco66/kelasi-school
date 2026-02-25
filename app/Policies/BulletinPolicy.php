<?php

namespace App\Policies;

use App\Domains\Academic\Models\Bulletin;
use App\Models\User;

class BulletinPolicy extends TenantPermissionPolicy
{
    public function validateBulletin(User $user, Bulletin $bulletin): bool
    {
        return $this->sameTenant($user, $bulletin) && $user->can('bulletins.valider');
    }

    public function lock(User $user, Bulletin $bulletin): bool
    {
        return $this->sameTenant($user, $bulletin) && $user->can('bulletins.verrouiller');
    }

    public function saveDecision(User $user, Bulletin $bulletin): bool
    {
        return $this->sameTenant($user, $bulletin) && $user->can('bulletins.valider');
    }

    public function updateAppreciation(User $user, Bulletin $bulletin): bool
    {
        return $this->sameTenant($user, $bulletin) && $user->can('bulletins.valider');
    }

    public function download(User $user, Bulletin $bulletin): bool
    {
        return $this->checkModelPermission($user, $bulletin, ['view']);
    }
}
