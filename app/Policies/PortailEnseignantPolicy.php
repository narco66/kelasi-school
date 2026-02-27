<?php

namespace App\Policies;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Models\User;

class PortailEnseignantPolicy
{
    /**
     * L'enseignant peut saisir des notes pour une évaluation s'il est affecté à la classe.
     */
    public function saisirNotes(User $user, Evaluation $evaluation): bool
    {
        return $this->isAffectedToClasse($user, $evaluation->classe_id);
    }

    /**
     * L'enseignant peut voir les élèves d'une classe s'il y est affecté.
     */
    public function voirClasse(User $user, Classe $classe): bool
    {
        return $this->isAffectedToClasse($user, $classe->id);
    }

    private function isAffectedToClasse(User $user, int $classeId): bool
    {
        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        if (!$anneeActive) {
            return false;
        }

        return AffectationEnseignant::where('user_id', $user->id)
            ->where('classe_id', $classeId)
            ->where('annee_scolaire_id', $anneeActive->id)
            ->exists();
    }
}
