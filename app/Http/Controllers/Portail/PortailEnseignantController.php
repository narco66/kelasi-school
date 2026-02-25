<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortailEnseignantController extends Controller
{
    public function index(): Response
    {
        $user        = auth()->user();
        $enseignant  = $user->enseignant;
        $etablissementId = $user->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $affectations   = [];
        $evaluationsPending = [];
        $stats          = ['nb_classes' => 0, 'nb_eleves' => 0];

        if ($anneeActive) {
            $affectations = AffectationEnseignant::where('user_id', $user->id)
                ->where('annee_scolaire_id', $anneeActive->id)
                ->with(['classe', 'matiere'])
                ->get();

            $classeIds = $affectations->pluck('classe_id')->unique()->values();

            $stats = [
                'nb_classes' => $classeIds->count(),
                'nb_eleves'  => Inscription::where('annee_scolaire_id', $anneeActive->id)
                    ->where('statut', 'active')
                    ->whereIn('classe_id', $classeIds)
                    ->count(),
            ];

            $evaluationsPending = Evaluation::whereIn('classe_id', $classeIds)
                ->where('user_createur_id', $user->id)
                ->whereIn('statut', ['brouillon', 'soumis'])
                ->with(['classe', 'matiere', 'periode'])
                ->orderByDesc('date_eval')
                ->limit(10)
                ->get(['id', 'libelle', 'date_eval', 'statut', 'classe_id', 'matiere_id', 'periode_id']);
        }

        return Inertia::render('Portail/Enseignant/Index', [
            'enseignant'         => $enseignant ? [
                'id'     => $enseignant->id,
                'nom'    => $enseignant->nom,
                'prenom' => $enseignant->prenom,
            ] : null,
            'anneeActive'        => $anneeActive,
            'affectations'       => $affectations,
            'evaluationsPending' => $evaluationsPending,
            'stats'              => $stats,
        ]);
    }
}
