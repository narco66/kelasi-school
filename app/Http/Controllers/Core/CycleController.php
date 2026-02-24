<?php

namespace App\Http\Controllers\Core;

use App\Domains\Core\Models\Cycle;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CycleController extends Controller
{
    public function index(): Response
    {
        $this->authorize('cycles.view');

        $cycles = Cycle::where('etablissement_id', auth()->user()->etablissement_id)
            ->orderBy('ordre')
            ->withCount('niveaux')
            ->get();

        return Inertia::render('Core/Cycles/Index', [
            'cycles' => $cycles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('cycles.manage');

        $validated = $request->validate([
            'libelle' => 'required|string|max:100',
            'ordre'   => 'nullable|integer|min:0',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;
        Cycle::create($validated);

        return back()->with('success', 'Cycle créé avec succès.');
    }

    public function update(Request $request, Cycle $cycle): RedirectResponse
    {
        $this->authorize('cycles.manage');
        abort_if($cycle->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'libelle' => 'required|string|max:100',
            'ordre'   => 'nullable|integer|min:0',
        ]);

        $cycle->update($validated);
        return back()->with('success', 'Cycle mis à jour.');
    }

    public function destroy(Cycle $cycle): RedirectResponse
    {
        $this->authorize('cycles.manage');
        abort_if($cycle->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($cycle->niveaux()->exists()) {
            return back()->with('error', 'Impossible de supprimer un cycle contenant des niveaux.');
        }

        $cycle->delete();
        return back()->with('success', 'Cycle supprimé.');
    }
}
