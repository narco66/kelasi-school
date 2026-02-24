<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\TypeEvaluation;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TypeEvaluationController extends Controller
{
    public function index(): Response
    {
        $this->authorize('type_evaluations.view');

        $types = TypeEvaluation::where('etablissement_id', auth()->user()->etablissement_id)
            ->withCount('evaluations')
            ->orderBy('libelle')
            ->get();

        return Inertia::render('Academic/TypesEvaluation/Index', [
            'types' => $types,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('type_evaluations.manage');

        $validated = $request->validate([
            'libelle'           => 'required|string|max:100',
            'bareme_defaut'     => 'required|numeric|min:1|max:1000',
            'poids'             => 'required|numeric|min:0|max:1',
            'nb_min_par_periode' => 'nullable|integer|min:0',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;

        TypeEvaluation::create($validated);
        return back()->with('success', 'Type d\'évaluation créé avec succès.');
    }

    public function update(Request $request, TypeEvaluation $typeEvaluation): RedirectResponse
    {
        $this->authorize('type_evaluations.manage');
        abort_if($typeEvaluation->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'libelle'           => 'required|string|max:100',
            'bareme_defaut'     => 'required|numeric|min:1|max:1000',
            'poids'             => 'required|numeric|min:0|max:1',
            'nb_min_par_periode' => 'nullable|integer|min:0',
        ]);

        $typeEvaluation->update($validated);
        return back()->with('success', 'Type d\'évaluation mis à jour.');
    }

    public function destroy(TypeEvaluation $typeEvaluation): RedirectResponse
    {
        $this->authorize('type_evaluations.manage');
        abort_if($typeEvaluation->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($typeEvaluation->evaluations()->exists()) {
            return back()->with('error', 'Impossible de supprimer un type lié à des évaluations.');
        }

        $typeEvaluation->delete();
        return back()->with('success', 'Type d\'évaluation supprimé.');
    }
}
