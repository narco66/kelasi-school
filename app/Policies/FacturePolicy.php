<?php

namespace App\Policies;

use App\Domains\Finance\Models\Facture;
use App\Models\User;

class FacturePolicy extends TenantPermissionPolicy
{
    public function emit(User $user, Facture $facture): bool
    {
        return $this->checkModelPermission($user, $facture, ['edit']);
    }

    public function cancel(User $user, Facture $facture): bool
    {
        return $this->checkModelPermission($user, $facture, ['annuler']);
    }

    public function encaisser(User $user, Facture $facture): bool
    {
        return $this->sameTenant($user, $facture) && $user->can('paiements.encaisser');
    }

    public function cancelPaiement(User $user, Facture $facture): bool
    {
        return $this->sameTenant($user, $facture) && $user->can('paiements.annuler');
    }

    public function download(User $user, Facture $facture): bool
    {
        return $this->checkModelPermission($user, $facture, ['view']);
    }

    public function generateBulk(User $user): bool
    {
        return $user->can('factures.create');
    }
}
