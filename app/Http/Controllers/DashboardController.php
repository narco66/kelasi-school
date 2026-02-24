<?php

namespace App\Http\Controllers;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $stats = [];

        if ($anneeActive) {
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
            ];
        }

        return Inertia::render('Dashboard', [
            'stats'      => $stats,
            'anneeActive' => $anneeActive,
        ]);
    }
}
