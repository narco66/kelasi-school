<?php

namespace App\Http\Controllers\Core;

use App\Domains\Core\Models\Salle;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalleController extends Controller
{
    public function index(): Response
    {
        $this->authorize('salles.view');

        $salles = Salle::where('etablissement_id', auth()->user()->etablissement_id)
            ->orderBy('code')
            ->get();

        return Inertia::render('Core/Salles/Index', [
            'salles' => $salles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('salles.manage');

        $validated = $request->validate([
            'code'       => 'required|string|max:30',
            'libelle'    => 'required|string|max:100',
            'type_salle' => 'required|in:standard,labo,informatique,sport,autre',
            'capacite'   => 'nullable|integer|min:1',
            'disponible' => 'boolean',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;
        Salle::create($validated);

        return back()->with('success', 'Salle créée avec succès.');
    }

    public function update(Request $request, Salle $salle): RedirectResponse
    {
        $this->authorize('salles.manage');
        abort_if($salle->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'code'       => 'required|string|max:30',
            'libelle'    => 'required|string|max:100',
            'type_salle' => 'required|in:standard,labo,informatique,sport,autre',
            'capacite'   => 'nullable|integer|min:1',
            'disponible' => 'boolean',
        ]);

        $salle->update($validated);
        return back()->with('success', 'Salle mise à jour.');
    }

    public function destroy(Salle $salle): RedirectResponse
    {
        $this->authorize('salles.manage');
        abort_if($salle->etablissement_id !== auth()->user()->etablissement_id, 403);

        $salle->delete();
        return back()->with('success', 'Salle supprimée.');
    }
}
