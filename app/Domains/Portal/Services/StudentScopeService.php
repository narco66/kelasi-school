<?php

namespace App\Domains\Portal\Services;

use App\Domains\People\Models\Eleve;
use App\Models\User;

class StudentScopeService
{
    /**
     * Retourne l'élève associé à l'utilisateur authentifié, ou abort(403).
     */
    public function getEleve(User $user): Eleve
    {
        $eleve = Eleve::where('user_id', $user->id)->first();
        abort_if(!$eleve, 403, 'Aucun profil élève associé à ce compte.');
        return $eleve;
    }

    /**
     * Vérifie que l'élève appartient à l'utilisateur (compare user_id).
     */
    public function assertOwns(User $user, Eleve $eleve): void
    {
        abort_if($eleve->user_id !== $user->id, 403, 'Accès non autorisé à ce profil élève.');
    }
}
