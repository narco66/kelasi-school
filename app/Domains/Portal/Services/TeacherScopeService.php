<?php

namespace App\Domains\Portal\Services;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Models\User;
use Illuminate\Support\Collection;

class TeacherScopeService
{
    /**
     * Retourne les classe_ids de l'enseignant pour l'année scolaire active.
     */
    public function classeIds(User $user): Collection
    {
        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        if (!$anneeActive) {
            return collect();
        }

        return AffectationEnseignant::where('user_id', $user->id)
            ->where('annee_scolaire_id', $anneeActive->id)
            ->pluck('classe_id')
            ->unique()
            ->values();
    }

    /**
     * Vérifie que l'enseignant est affecté à la classe de cette évaluation, ou abort(403).
     */
    public function assertOwnsEvaluation(User $user, Evaluation $evaluation): void
    {
        $allowed = $this->classeIds($user)->contains($evaluation->classe_id);
        abort_if(!$allowed, 403, 'Accès non autorisé à cette évaluation.');
    }

    /**
     * Vérifie que l'enseignant est affecté à cette classe, ou abort(403).
     */
    public function assertOwnsClasse(User $user, int $classeId): void
    {
        $allowed = $this->classeIds($user)->contains($classeId);
        abort_if(!$allowed, 403, 'Accès non autorisé à cette classe.');
    }
}
