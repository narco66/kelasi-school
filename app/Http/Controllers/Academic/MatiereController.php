<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\CoefficientMatiere;
use App\Domains\Academic\Models\Matiere;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Cycle;
use App\Domains\Core\Models\Niveau;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MatiereController extends Controller
{
    public function index(): Response
    {
        $this->authorize('matieres.view');

        $etablissementId = auth()->user()->etablissement_id;

        $matieres = Matiere::where('etablissement_id', $etablissementId)
            ->with(['cycle:id,libelle'])
            ->withCount('affectations')
            ->orderBy('cycle_id')
            ->orderBy('libelle')
            ->get();

        $cycles = Cycle::where('etablissement_id', $etablissementId)
            ->orderBy('ordre')
            ->get(['id', 'libelle']);

        return Inertia::render('Academic/Matieres/Index', [
            'matieres' => $matieres,
            'cycles'   => $cycles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('matieres.manage');

        $validated = $request->validate([
            'code'     => 'required|string|max:20',
            'libelle'  => 'required|string|max:100',
            'cycle_id' => 'nullable|exists:cycles,id',
            'type'     => 'nullable|in:fondamentale,optionnelle,activite,principale,transversale',
            'couleur'  => 'nullable|string|max:7',
        ]);

        $validated['type'] = $this->normalizeMatiereType($validated['type'] ?? null);
        $validated['etablissement_id'] = auth()->user()->etablissement_id;

        Matiere::create($validated);
        return back()->with('success', 'Matière créée avec succès.');
    }

    public function update(Request $request, Matiere $matiere): RedirectResponse
    {
        $this->authorize('matieres.manage');
        abort_if($matiere->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'code'     => 'required|string|max:20',
            'libelle'  => 'required|string|max:100',
            'cycle_id' => 'nullable|exists:cycles,id',
            'type'     => 'nullable|in:fondamentale,optionnelle,activite,principale,transversale',
            'couleur'  => 'nullable|string|max:7',
        ]);

        $validated['type'] = $this->normalizeMatiereType($validated['type'] ?? null);
        $matiere->update($validated);
        return back()->with('success', 'Matière mise à jour.');
    }

    public function destroy(Matiere $matiere): RedirectResponse
    {
        $this->authorize('matieres.manage');
        abort_if($matiere->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($matiere->evaluations()->exists()) {
            return back()->with('error', 'Impossible de supprimer une matière liée à des évaluations.');
        }

        $matiere->coefficients()->delete();
        $matiere->delete();
        return back()->with('success', 'Matière supprimée.');
    }

    // ─── Coefficients ─────────────────────────────────────────────────────────

    public function coefficients(Matiere $matiere): Response
    {
        $this->authorize('matieres.manage');
        abort_if($matiere->etablissement_id !== auth()->user()->etablissement_id, 403);

        $etablissementId = auth()->user()->etablissement_id;

        $coefficients = CoefficientMatiere::where('matiere_id', $matiere->id)
            ->with(['niveau:id,libelle', 'classe:id,libelle', 'anneeScolaire:id,code'])
            ->get();

        $niveaux = Niveau::query()
            ->whereHas('cycle', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->with('cycle:id,libelle')
            ->orderBy('ordre')
            ->get(['id', 'libelle', 'cycle_id']);

        $annees = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->orderByDesc('date_debut')
            ->get(['id', 'code']);

        return Inertia::render('Academic/Matieres/Coefficients', [
            'matiere'      => $matiere,
            'coefficients' => $coefficients,
            'niveaux'      => $niveaux,
            'annees'       => $annees,
        ]);
    }

    public function storeCoefficient(Request $request, Matiere $matiere): RedirectResponse
    {
        $this->authorize('matieres.manage');
        abort_if($matiere->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'niveau_id'         => 'nullable|exists:niveaux,id',
            'coefficient'       => 'required|numeric|min:0.5|max:20',
            'obligatoire'       => 'boolean',
        ]);

        $validated['matiere_id'] = $matiere->id;

        CoefficientMatiere::updateOrCreate(
            [
                'matiere_id'         => $matiere->id,
                'annee_scolaire_id'  => $validated['annee_scolaire_id'],
                'niveau_id'          => $validated['niveau_id'] ?? null,
                'classe_id'          => null,
            ],
            $validated
        );

        return back()->with('success', 'Coefficient enregistré.');
    }

    public function destroyCoefficient(Matiere $matiere, CoefficientMatiere $coefficient): RedirectResponse
    {
        $this->authorize('matieres.manage');
        abort_if($matiere->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($coefficient->matiere_id !== $matiere->id, 403);

        $coefficient->delete();
        return back()->with('success', 'Coefficient supprimé.');
    }
    private function normalizeMatiereType(?string $type): ?string
    {
        return match ($type) {
            'principale' => 'fondamentale',
            'transversale' => 'activite',
            default => $type,
        };
    }
}
