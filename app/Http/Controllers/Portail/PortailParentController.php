<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Finance\Models\Facture;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortailParentController extends Controller
{
    public function index(): Response
    {
        $user   = auth()->user();
        $parent = $user->parentEleve()->with([
            'eleves.inscriptions' => fn ($q) => $q->where('statut', 'active')
                ->with(['classe', 'anneeScolaire']),
        ])->first();

        $enfants = [];

        if ($parent) {
            foreach ($parent->eleves as $eleve) {
                $inscriptionActive = $eleve->inscriptions->first();

                $bulletins = $eleve->bulletins()
                    ->whereIn('statut', ['valide', 'verrouille'])
                    ->with('periode')
                    ->orderByDesc('created_at')
                    ->get(['id', 'eleve_id', 'periode_id', 'statut', 'created_at']);

                $factures = Facture::where('eleve_id', $eleve->id)
                    ->where('statut', '!=', 'annulee')
                    ->orderByDesc('date_emission')
                    ->get(['id', 'reference', 'montant_total', 'montant_du', 'montant_paye', 'statut', 'date_emission', 'date_echeance']);

                $absences = $eleve->absences()
                    ->where('date_absence', '>=', now()->startOfMonth())
                    ->orderByDesc('date_absence')
                    ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);

                $enfants[] = [
                    'id'         => $eleve->id,
                    'nom'        => $eleve->nom,
                    'prenom'     => $eleve->prenom,
                    'matricule'  => $eleve->matricule,
                    'photo_path' => $eleve->photo_path,
                    'lien'       => $eleve->pivot->lien ?? null,
                    'inscription'=> $inscriptionActive ? [
                        'id'     => $inscriptionActive->id,
                        'classe' => $inscriptionActive->classe,
                        'annee'  => $inscriptionActive->anneeScolaire,
                    ] : null,
                    'bulletins'  => $bulletins,
                    'factures'   => $factures,
                    'absences'   => $absences,
                ];
            }
        }

        return Inertia::render('Portail/Parent/Index', [
            'parent'  => $parent ? [
                'id'     => $parent->id,
                'nom'    => $parent->nom,
                'prenom' => $parent->prenom,
                'email'  => $parent->email,
            ] : null,
            'enfants' => $enfants,
        ]);
    }
}
