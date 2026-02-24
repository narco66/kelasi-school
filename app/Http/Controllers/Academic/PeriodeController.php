<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\Periode;
use App\Domains\Core\Models\AnneeScolaire;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PeriodeController extends Controller
{
    public function index(): Response
    {
        $this->authorize('periodes.view');

        $etablissementId = auth()->user()->etablissement_id;

        $annees = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->orderByDesc('date_debut')
            ->get(['id', 'code', 'statut']);

        // Keep frontend payload compatibility (`est_active`) while using the actual schema (`statut`).
        $annees->each(function (AnneeScolaire $annee): void {
            $annee->setAttribute('est_active', $annee->statut === 'active');
        });

        $anneeActiveId = $annees->firstWhere('est_active', true)?->id ?? $annees->first()?->id;

        $periodes = Periode::whereIn('annee_scolaire_id', $annees->pluck('id'))
            ->with(['anneeScolaire:id,code'])
            ->orderBy('annee_scolaire_id')
            ->orderBy('rang')
            ->get();

        return Inertia::render('Academic/Periodes/Index', [
            'periodes'      => $periodes,
            'annees'        => $annees,
            'anneeActiveId' => $anneeActiveId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('periodes.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'libelle'           => 'required|string|max:100',
            'date_debut'        => 'required|date',
            'date_fin'          => 'required|date|after_or_equal:date_debut',
            'rang'              => 'nullable|integer|min:1',
        ]);

        // Verify annee belongs to this establishment
        AnneeScolaire::where('id', $validated['annee_scolaire_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $validated['est_active'] = false;

        Periode::create($validated);
        return back()->with('success', 'Période créée avec succès.');
    }

    public function update(Request $request, Periode $periode): RedirectResponse
    {
        $this->authorize('periodes.manage');

        $etablissementId = auth()->user()->etablissement_id;
        AnneeScolaire::where('id', $periode->annee_scolaire_id)
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $validated = $request->validate([
            'libelle'    => 'required|string|max:100',
            'date_debut' => 'required|date',
            'date_fin'   => 'required|date|after_or_equal:date_debut',
            'rang'       => 'nullable|integer|min:1',
        ]);

        $periode->update($validated);
        return back()->with('success', 'Période mise à jour.');
    }

    public function activate(Periode $periode): RedirectResponse
    {
        $this->authorize('periodes.manage');

        $etablissementId = auth()->user()->etablissement_id;
        AnneeScolaire::where('id', $periode->annee_scolaire_id)
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        // Deactivate all periods of same annee
        Periode::where('annee_scolaire_id', $periode->annee_scolaire_id)
            ->update(['est_active' => false]);

        $periode->update(['est_active' => true]);
        return back()->with('success', "Période « {$periode->libelle} » activée.");
    }

    public function destroy(Periode $periode): RedirectResponse
    {
        $this->authorize('periodes.manage');

        $etablissementId = auth()->user()->etablissement_id;
        AnneeScolaire::where('id', $periode->annee_scolaire_id)
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        if ($periode->evaluations()->exists()) {
            return back()->with('error', 'Impossible de supprimer une période ayant des évaluations.');
        }

        $periode->delete();
        return back()->with('success', 'Période supprimée.');
    }
}
