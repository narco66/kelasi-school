<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Finance\Models\Facture;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortailEleveController extends Controller
{
    public function index(): Response
    {
        $user  = auth()->user();
        $eleve = $user->eleve()->with([
            'inscriptions' => fn ($q) => $q->where('statut', 'active')
                ->with(['classe', 'anneeScolaire']),
        ])->first();

        $inscriptionActive = null;
        $bulletins         = [];
        $factures          = [];
        $absences          = [];

        if ($eleve) {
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
                ->where('date_absence', '>=', now()->subDays(30))
                ->orderByDesc('date_absence')
                ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);
        }

        return Inertia::render('Portail/Eleve/Index', [
            'eleve' => $eleve ? [
                'id'         => $eleve->id,
                'nom'        => $eleve->nom,
                'prenom'     => $eleve->prenom,
                'matricule'  => $eleve->matricule,
                'photo_path' => $eleve->photo_path,
            ] : null,
            'inscription' => $inscriptionActive ? [
                'id'     => $inscriptionActive->id,
                'classe' => $inscriptionActive->classe,
                'annee'  => $inscriptionActive->anneeScolaire,
            ] : null,
            'bulletins' => $bulletins,
            'factures'  => $factures,
            'absences'  => $absences,
        ]);
    }
}
