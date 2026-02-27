<?php

namespace App\Domains\Portal\Services;

use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\ParentEleve;
use App\Models\User;
use Illuminate\Support\Collection;

class ParentScopeService
{
    /**
     * Retourne le ParentEleve associé à l'utilisateur, ou abort(403).
     */
    public function getParent(User $user): ParentEleve
    {
        $parent = ParentEleve::where('user_id', $user->id)->first();
        abort_if(!$parent, 403, 'Aucun profil parent associé à ce compte.');
        return $parent;
    }

    /**
     * Retourne les IDs des élèves que ce parent peut consulter
     * (via pivot eleve_parent.peut_consulter = true).
     */
    public function eleveIdsFor(User $user): Collection
    {
        $parent = $this->getParent($user);
        return $parent->eleves()
            ->wherePivot('peut_consulter', true)
            ->pluck('eleves.id');
    }

    /**
     * Vérifie que le parent peut consulter cet élève, ou abort(403).
     */
    public function assertCanViewEleve(User $user, Eleve $eleve): void
    {
        $parent = $this->getParent($user);

        $linked = $parent->eleves()
            ->wherePivot('eleve_id', $eleve->id)
            ->wherePivot('peut_consulter', true)
            ->exists();

        abort_if(!$linked, 403, 'Accès non autorisé à cet élève.');
    }
}
