<?php

namespace App\Http\Controllers\Core;

use App\Domains\Core\Models\Cycle;
use App\Domains\Core\Models\Niveau;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NiveauController extends Controller
{
    public function index(): Response
    {
        $this->authorize('niveaux.view');

        $niveaux = Niveau::query()
            ->whereHas('cycle', fn($q) => $q->where('etablissement_id', auth()->user()->etablissement_id))
            ->with(['cycle:id,libelle'])
            ->withCount('classes')
            ->orderBy('ordre')
            ->get();

        $cycles = Cycle::where('etablissement_id', auth()->user()->etablissement_id)
            ->orderBy('ordre')
            ->get(['id', 'libelle']);

        return Inertia::render('Core/Niveaux/Index', [
            'niveaux' => $niveaux,
            'cycles'  => $cycles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('niveaux.manage');

        $validated = $request->validate([
            'cycle_id' => 'required|exists:cycles,id',
            'libelle'  => 'required|string|max:100',
            'ordre'    => 'nullable|integer|min:0',
        ]);

        // Ensure cycle belongs to this establishment
        $cycle = Cycle::where('id', $validated['cycle_id'])
            ->where('etablissement_id', auth()->user()->etablissement_id)
            ->firstOrFail();

        Niveau::create($validated);
        return back()->with('success', 'Niveau créé avec succès.');
    }

    public function update(Request $request, Niveau $niveau): RedirectResponse
    {
        $this->authorize('niveaux.manage');
        abort_if($niveau->cycle->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'cycle_id' => 'required|exists:cycles,id',
            'libelle'  => 'required|string|max:100',
            'ordre'    => 'nullable|integer|min:0',
        ]);

        $niveau->update($validated);
        return back()->with('success', 'Niveau mis à jour.');
    }

    public function destroy(Niveau $niveau): RedirectResponse
    {
        $this->authorize('niveaux.manage');
        abort_if($niveau->cycle->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($niveau->classes()->exists()) {
            return back()->with('error', 'Impossible de supprimer un niveau avec des classes.');
        }

        $niveau->delete();
        return back()->with('success', 'Niveau supprimé.');
    }
}
