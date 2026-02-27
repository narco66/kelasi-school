<?php

namespace App\Http\Controllers\Documents;

use App\Domains\Documents\Models\Document;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('documents.view');

        $etablissementId = auth()->user()->etablissement_id;

        $base = Document::where('etablissement_id', $etablissementId);

        $stats = [
            'total'             => (clone $base)->count(),
            'brouillons'        => (clone $base)->where('statut', 'brouillon')->count(),
            'en_attente'        => (clone $base)->where('statut', 'soumis')->count(),
            'valides_today'     => (clone $base)->where('statut', 'valide')
                                    ->whereDate('date_validation', today())->count(),
            'imprimes'          => (clone $base)->where('statut', 'imprime')->count(),
            'annules'           => (clone $base)->where('statut', 'annule')->count(),
        ];

        $recents = Document::with([
                'typeDocument:id,code,libelle,couleur',
                'createdBy:id,prenom,nom',
            ])
            ->where('etablissement_id', $etablissementId)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'numero', 'statut', 'type_document_id', 'created_by', 'created_at']);

        $parType = Document::where('etablissement_id', $etablissementId)
            ->selectRaw('type_document_id, statut, COUNT(*) as total')
            ->groupBy('type_document_id', 'statut')
            ->with('typeDocument:id,code,libelle')
            ->get();

        return Inertia::render('Documents/Dashboard', [
            'stats'   => $stats,
            'recents' => $recents,
            'parType' => $parType,
        ]);
    }
}
