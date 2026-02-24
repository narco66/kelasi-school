<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Matiere;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\Periode;
use App\Domains\Academic\Models\TypeEvaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EvaluationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('evaluations.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = Evaluation::with([
                'classe:id,libelle',
                'matiere:id,libelle,couleur',
                'periode:id,libelle',
                'typeEvaluation:id,libelle',
            ])
            ->whereHas('classe', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->withCount('notes');

        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($periodeId = $request->get('periode_id')) {
            $query->where('periode_id', $periodeId);
        }
        if ($matiereId = $request->get('matiere_id')) {
            $query->where('matiere_id', $matiereId);
        }
        if ($statut = $request->get('statut')) {
            $query->where('statut', $statut);
        }

        $evaluations = $query->orderByDesc('date_eval')
            ->paginate(25)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        $matieres = Matiere::where('etablissement_id', $etablissementId)
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'couleur']);

        $periodes = $anneeActive
            ? Periode::where('annee_scolaire_id', $anneeActive->id)
                ->orderBy('rang')
                ->get(['id', 'libelle', 'rang'])
            : collect();

        $typesEval = TypeEvaluation::where('etablissement_id', $etablissementId)
            ->get(['id', 'libelle', 'bareme_defaut']);

        return Inertia::render('Academic/Evaluations/Index', [
            'evaluations' => $evaluations,
            'classes'     => $classes,
            'matieres'    => $matieres,
            'periodes'    => $periodes,
            'typesEval'   => $typesEval,
            'anneeActive' => $anneeActive,
            'filters'     => $request->only('classe_id', 'periode_id', 'matiere_id', 'statut'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('evaluations.create');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'          => 'required|exists:classes,id',
            'matiere_id'         => 'required|exists:matieres,id',
            'periode_id'         => 'required|exists:periodes,id',
            'type_evaluation_id' => 'required|exists:type_evaluations,id',
            'libelle'            => 'nullable|string|max:200',
            'date_eval'          => 'required|date',
            'bareme'             => 'required|numeric|min:1|max:100',
        ]);

        Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        Matiere::where('id', $validated['matiere_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $evaluation = Evaluation::create([
            ...$validated,
            'statut'           => 'brouillon',
            'user_createur_id' => auth()->id(),
        ]);

        return redirect()->route('evaluations.show', $evaluation)
            ->with('success', 'Évaluation créée.');
    }

    public function show(Evaluation $evaluation): Response
    {
        $this->authorize('evaluations.view');
        $this->checkOwnership($evaluation);

        $evaluation->load([
            'classe:id,libelle',
            'matiere:id,libelle,couleur',
            'periode:id,libelle',
            'typeEvaluation:id,libelle,bareme_defaut',
            'createur:id,nom,prenom',
        ]);

        // All active students in this class
        $inscriptions = Inscription::where('classe_id', $evaluation->classe_id)
            ->where('statut', 'active')
            ->with('eleve:id,nom,prenom,matricule,sexe')
            ->orderBy('numero_ordre')
            ->get();

        // Existing notes keyed by eleve_id
        $notesMap = Note::where('evaluation_id', $evaluation->id)
            ->get()
            ->keyBy('eleve_id');

        $rows = $inscriptions->map(fn($insc) => [
            'eleve_id'     => $insc->eleve_id,
            'eleve'        => $insc->eleve,
            'note_id'      => $notesMap->get($insc->eleve_id)?->id,
            'valeur'       => $notesMap->get($insc->eleve_id)?->valeur,
            'code_absence' => $notesMap->get($insc->eleve_id)?->code_absence,
            'appreciation' => $notesMap->get($insc->eleve_id)?->appreciation,
        ]);

        return Inertia::render('Academic/Evaluations/Show', [
            'evaluation' => $evaluation,
            'rows'       => $rows,
        ]);
    }

    public function update(Request $request, Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('evaluations.edit');
        $this->checkOwnership($evaluation);
        abort_if($evaluation->isLocked(), 403, 'Évaluation verrouillée.');

        $validated = $request->validate([
            'libelle'   => 'nullable|string|max:200',
            'date_eval' => 'required|date',
            'bareme'    => 'required|numeric|min:1|max:100',
        ]);

        $evaluation->update($validated);

        return back()->with('success', 'Évaluation mise à jour.');
    }

    public function submit(Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('evaluations.soumettre');
        $this->checkOwnership($evaluation);
        abort_if($evaluation->statut !== 'brouillon', 422, 'Statut invalide.');

        $evaluation->update(['statut' => 'soumis']);

        return back()->with('success', 'Évaluation soumise pour validation.');
    }

    public function approve(Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('evaluations.valider');
        $this->checkOwnership($evaluation);
        abort_if($evaluation->statut !== 'soumis', 422, 'Statut invalide.');

        $evaluation->update([
            'statut'             => 'valide',
            'user_validateur_id' => auth()->id(),
            'date_validation'    => now(),
        ]);

        return back()->with('success', 'Évaluation validée.');
    }

    public function lock(Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('evaluations.verrouiller');
        $this->checkOwnership($evaluation);
        abort_if($evaluation->statut !== 'valide', 422, 'Statut invalide.');

        $evaluation->update(['statut' => 'verrouille']);

        return back()->with('success', 'Évaluation verrouillée.');
    }

    public function destroy(Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('evaluations.create');
        $this->checkOwnership($evaluation);
        abort_if($evaluation->statut !== 'brouillon', 422, 'Seules les évaluations en brouillon peuvent être supprimées.');

        $evaluation->delete();

        return redirect()->route('evaluations.index')->with('success', 'Évaluation supprimée.');
    }

    private function checkOwnership(Evaluation $evaluation): void
    {
        $evaluation->loadMissing('classe');
        abort_if($evaluation->classe->etablissement_id !== auth()->user()->etablissement_id, 403);
    }
}
