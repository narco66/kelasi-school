<?php

namespace App\Policies;

use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\ParentEleve;
use App\Models\User;

class PortailParentPolicy
{
    /**
     * Le parent peut consulter un élève uniquement si le pivot peut_consulter = true.
     */
    public function view(User $user, Eleve $eleve): bool
    {
        $parent = ParentEleve::where('user_id', $user->id)->first();
        if (!$parent) {
            return false;
        }

        return $parent->eleves()
            ->wherePivot('eleve_id', $eleve->id)
            ->wherePivot('peut_consulter', true)
            ->exists();
    }
}
