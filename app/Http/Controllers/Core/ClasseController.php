<?php

namespace App\Http\Controllers\Core;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Niveau;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClasseController extends Controller
{
    public function index(): Response
    {
        $this->authorize('classes.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $classes = Classe::where('etablissement_id', $etablissementId)
            ->when($anneeActive, fn($q) => $q->where('annee_scolaire_id', $anneeActive->id))
            ->with(['niveau.cycle', 'profPrincipal:id,nom,prenom'])
            ->withCount(['inscriptions as effectif' => fn($q) => $q->where('statut', 'active')])
            ->orderBy('libelle')
            ->get();

        $niveaux = Niveau::query()
            ->whereHas('cycle', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->with('cycle:id,libelle')
            ->orderBy('ordre')
            ->get(['id', 'libelle', 'cycle_id']);

        $annees = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->orderByDesc('code')
            ->get(['id', 'code', 'statut']);

        $professeurs = User::where('etablissement_id', $etablissementId)
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['enseignant', 'direction']))
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom']);

        return Inertia::render('Core/Classes/Index', [
            'classes'    => $classes,
            'niveaux'    => $niveaux,
            'annees'     => $annees,
            'anneeActive' => $anneeActive,
            'professeurs' => $professeurs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('classes.manage');

        $validated = $request->validate([
            'annee_scolaire_id'       => 'required|exists:annees_scolaires,id',
            'niveau_id'               => 'required|exists:niveaux,id',
            'libelle'                 => 'required|string|max:50',
            'capacite'                => 'nullable|integer|min:1|max:200',
            'prof_principal_user_id'  => 'nullable|exists:users,id',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;
        Classe::create($validated);

        return back()->with('success', 'Classe créée avec succès.');
    }

    public function update(Request $request, Classe $classe): RedirectResponse
    {
        $this->authorize('classes.manage');
        abort_if($classe->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'niveau_id'               => 'required|exists:niveaux,id',
            'libelle'                 => 'required|string|max:50',
            'capacite'                => 'nullable|integer|min:1|max:200',
            'prof_principal_user_id'  => 'nullable|exists:users,id',
        ]);

        $classe->update($validated);
        return back()->with('success', 'Classe mise à jour.');
    }

    public function destroy(Classe $classe): RedirectResponse
    {
        $this->authorize('classes.manage');
        abort_if($classe->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($classe->inscriptions()->where('statut', 'active')->exists()) {
            return back()->with('error', 'Impossible de supprimer une classe avec des élèves inscrits.');
        }

        $classe->delete();
        return back()->with('success', 'Classe supprimée.');
    }
}
