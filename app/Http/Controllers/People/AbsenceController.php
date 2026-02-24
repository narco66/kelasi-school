<?php

namespace App\Http\Controllers\People;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Absence;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbsenceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('absences.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = Absence::with([
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
            ])
            ->whereHas('classe', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($anneeActive) {
            $query->where('annee_scolaire_id', $anneeActive->id);
        }
        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($eleveId = $request->get('eleve_id')) {
            $query->where('eleve_id', $eleveId);
        }
        if ($date = $request->get('date')) {
            $query->where('date_absence', $date);
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        if ($request->has('justifiee') && $request->get('justifiee') !== '') {
            $query->where('justifiee', (bool) $request->get('justifiee'));
        }

        $absences = $query->orderByDesc('date_absence')
            ->orderBy('classe_id')
            ->paginate(30)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        // Elèves for the selected classe (for the form)
        $elevesClasse = [];
        if ($classeId = $request->get('classe_id')) {
            $elevesClasse = Inscription::where('classe_id', $classeId)
                ->where('statut', 'active')
                ->with('eleve:id,nom,prenom,matricule')
                ->orderBy('numero_ordre')
                ->get()
                ->map(fn($i) => $i->eleve);
        }

        // Stats
        $statsBase = Absence::whereHas('classe', fn($q) => $q->where('etablissement_id', $etablissementId));
        if ($anneeActive) {
            $statsBase->where('annee_scolaire_id', $anneeActive->id);
        }
        $stats = [
            'total'          => (clone $statsBase)->count(),
            'non_justifiees' => (clone $statsBase)->where('justifiee', false)->count(),
            'justifiees'     => (clone $statsBase)->where('justifiee', true)->count(),
        ];

        return Inertia::render('People/Absences/Index', [
            'absences'    => $absences,
            'classes'     => $classes,
            'anneeActive' => $anneeActive,
            'stats'       => $stats,
            'filters'     => $request->only('classe_id', 'eleve_id', 'date', 'type', 'justifiee'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('absences.saisir');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'eleve_id'     => 'required|exists:eleves,id',
            'classe_id'    => 'required|exists:classes,id',
            'date_absence' => 'required|date',
            'type'         => 'required|in:absence,retard,renvoi',
            'motif'        => 'nullable|string|max:500',
            'justifiee'    => 'boolean',
        ]);

        $validated['annee_scolaire_id'] = $anneeActive->id;

        Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $validated['user_saisie_id'] = auth()->id();

        Absence::create($validated);

        return back()->with('success', 'Absence enregistrée.');
    }

    public function justify(Request $request, Absence $absence): RedirectResponse
    {
        $this->authorize('absences.saisir');

        $absence->loadMissing('classe');
        abort_if($absence->classe->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'motif' => 'nullable|string|max:500',
        ]);

        $absence->update([...$validated, 'justifiee' => true]);

        return back()->with('success', 'Absence mise à jour.');
    }

    public function destroy(Absence $absence): RedirectResponse
    {
        $this->authorize('absences.saisir');

        $absence->loadMissing('classe');
        abort_if($absence->classe->etablissement_id !== auth()->user()->etablissement_id, 403);

        $absence->delete();

        return back()->with('success', 'Absence supprimée.');
    }

    // Returns elèves for a given classe (AJAX-like via Inertia partial)
    public function elevesParClasse(Request $request): \Illuminate\Http\JsonResponse
    {
        $etablissementId = auth()->user()->etablissement_id;

        $classeId = $request->get('classe_id');

        Classe::where('id', $classeId)
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $eleves = Inscription::where('classe_id', $classeId)
            ->where('statut', 'active')
            ->with('eleve:id,nom,prenom,matricule')
            ->orderBy('numero_ordre')
            ->get()
            ->map(fn($i) => $i->eleve);

        return response()->json($eleves);
    }
}
