<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Finance\Models\Frais;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FraisController extends Controller
{
    public function index(): Response
    {
        $this->authorize('frais.view');

        $frais = Frais::where('etablissement_id', auth()->user()->etablissement_id)
            ->withCount('tarifications')
            ->orderBy('libelle')
            ->get();

        return Inertia::render('Finance/Frais/Index', [
            'frais' => $frais,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('frais.manage');

        $validated = $request->validate([
            'code'              => 'required|string|max:20',
            'libelle'           => 'required|string|max:150',
            'periodicite'       => 'required|in:mensuel,trimestriel,semestriel,annuel,unique',
            'montant_defaut'    => 'nullable|numeric|min:0',
            'obligatoire'       => 'boolean',
            'compte_comptable'  => 'nullable|string|max:50',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;

        Frais::create($validated);
        return back()->with('success', 'Frais créé avec succès.');
    }

    public function update(Request $request, Frais $frais): RedirectResponse
    {
        $this->authorize('frais.manage');
        abort_if($frais->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'code'              => 'required|string|max:20',
            'libelle'           => 'required|string|max:150',
            'periodicite'       => 'required|in:mensuel,trimestriel,semestriel,annuel,unique',
            'montant_defaut'    => 'nullable|numeric|min:0',
            'obligatoire'       => 'boolean',
            'compte_comptable'  => 'nullable|string|max:50',
        ]);

        $frais->update($validated);
        return back()->with('success', 'Frais mis à jour.');
    }

    public function destroy(Frais $frais): RedirectResponse
    {
        $this->authorize('frais.manage');
        abort_if($frais->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($frais->tarifications()->exists()) {
            return back()->with('error', 'Impossible de supprimer des frais avec des tarifications configurées.');
        }

        $frais->delete();
        return back()->with('success', 'Frais supprimé.');
    }
}
