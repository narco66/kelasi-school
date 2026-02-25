<?php

namespace App\Policies;

use App\Domains\Finance\Models\Paiement;
use App\Models\User;

class PaiementPolicy extends TenantPermissionPolicy
{
    public function annuler(User $user, Paiement $paiement): bool
    {
        return $this->sameTenant($user, $paiement) && $user->can('paiements.annuler');
    }

    public function viewReceipt(User $user, Paiement $paiement): bool
    {
        return $this->sameTenant($user, $paiement) && $user->can('paiements.view');
    }
}
