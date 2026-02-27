<?php

namespace App\Policies;

use App\Domains\People\Models\Eleve;
use App\Models\User;

class PortailElevePolicy
{
    /**
     * L'élève ne peut consulter que son propre profil.
     */
    public function view(User $user, Eleve $eleve): bool
    {
        return $user->id === $eleve->user_id;
    }
}
