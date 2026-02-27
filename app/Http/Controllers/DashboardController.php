<?php

namespace App\Http\Controllers;

use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\People\Models\Absence;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $etablissementId = $user->etablissement_id;

        // Role-based redirect
        if ($user->hasRole('parent')) {
            return redirect()->route('portail.parent.index');
        }
        if ($user->hasRole('eleve')) {
            return redirect()->route('portail.eleve.index');
        }
        if ($user->hasRole('enseignant') && ! $user->hasAnyRole(['direction', 'super_admin', 'secretariat'])) {
            return redirect()->route('portail.enseignant.index');
        }

        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        $stats = [];

        if ($anneeActive) {
            $classeIds = Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->pluck('id');

            $totalFacture  = Facture::where('annee_scolaire_id', $anneeActive->id)
                ->whereNotIn('statut', ['brouillon', 'annulee'])
                ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
                ->sum('montant_du');

            $totalEncaisse = Paiement::where('statut', 'valide')
                ->whereHas('facture', fn ($q) => $q->where('annee_scolaire_id', $anneeActive->id)
                    ->whereHas('eleve', fn ($q2) => $q2->where('etablissement_id', $etablissementId))
                )
                ->sum('montant');

            $stats = [
                'total_eleves' => Inscription::where('annee_scolaire_id', $anneeActive->id)
                    ->where('statut', 'active')
                    ->count(),

                'total_classes' => Classe::where('annee_scolaire_id', $anneeActive->id)
                    ->where('etablissement_id', $etablissementId)
                    ->count(),

                'recettes_mois' => Paiement::query()
                    ->whereHas('facture', fn($q) => $q->where('annee_scolaire_id', $anneeActive->id))
                    ->where('statut', 'valide')
                    ->whereMonth('date_paiement', now()->month)
                    ->whereYear('date_paiement', now()->year)
                    ->sum('montant'),

                'impayés' => Facture::where('annee_scolaire_id', $anneeActive->id)
                    ->whereIn('statut', ['emise', 'partielle'])
                    ->count(),

                'absences_mois' => Absence::where('annee_scolaire_id', $anneeActive->id)
                    ->whereMonth('date_absence', now()->month)
                    ->whereYear('date_absence', now()->year)
                    ->where('justifiee', false)
                    ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
                    ->count(),

                'bulletins_generes' => Bulletin::where('annee_scolaire_id', $anneeActive->id)
                    ->whereIn('statut', ['valide', 'verrouille'])
                    ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
                    ->count(),

                'evals_pending' => Evaluation::whereIn('classe_id', $classeIds)
                    ->whereIn('statut', ['brouillon', 'soumis'])
                    ->count(),

                'taux_recouvrement' => $totalFacture > 0
                    ? round((float) $totalEncaisse / (float) $totalFacture * 100, 1)
                    : 0,

                'alertes' => [
                    'impayes_retard' => Facture::where('annee_scolaire_id', $anneeActive->id)
                        ->whereIn('statut', ['emise', 'partielle'])
                        ->where('date_echeance', '<', now()->toDateString())
                        ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
                        ->count(),
                    'retards_saisie' => Evaluation::whereIn('classe_id', $classeIds)
                        ->whereIn('statut', ['brouillon', 'soumis'])
                        ->where('date_eval', '<', now()->subDays(7)->toDateString())
                        ->count(),
                ],
            ];
        }

        return Inertia::render('Dashboard', [
            'stats'      => $stats,
            'anneeActive' => $anneeActive,
        ]);
    }
}
