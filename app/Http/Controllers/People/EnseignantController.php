<?php

namespace App\Http\Controllers\People;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Matiere;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Enseignant;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class EnseignantController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('enseignants.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = User::whereHas('enseignant', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->with([
                'enseignant',
                'roles:id,name',
                'affectations' => fn($q) => $anneeActive
                    ? $q->where('annee_scolaire_id', $anneeActive->id)
                        ->with(['classe:id,libelle', 'matiere:id,libelle,couleur'])
                    : $q->with(['classe:id,libelle', 'matiere:id,libelle,couleur']),
            ])
            ->withCount([
                'affectations as affectations_count' => fn($q) => $anneeActive
                    ? $q->where('annee_scolaire_id', $anneeActive->id)
                    : $q,
            ]);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $enseignants = $query->orderBy('nom')->orderBy('prenom')
            ->paginate(25)
            ->withQueryString();

        // Classes for affectation form
        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->with('niveau:id,libelle')
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'niveau_id'])
            : collect();

        $matieres = Matiere::where('etablissement_id', $etablissementId)
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'couleur']);

        return Inertia::render('People/Enseignants/Index', [
            'enseignants' => $enseignants,
            'classes'     => $classes,
            'matieres'    => $matieres,
            'anneeActive' => $anneeActive,
            'filters'     => $request->only('search'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('enseignants.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'prenom'              => 'required|string|max:100',
            'nom'                 => 'required|string|max:100',
            'email'               => 'required|email|unique:users,email',
            'telephone'           => 'nullable|string|max:20',
            'matricule'           => 'nullable|string|max:50',
            'specialite'          => 'nullable|string|max:150',
            'diplome'             => 'nullable|string|max:150',
            'type_contrat'        => 'nullable|string|max:50',
            'date_embauche'       => 'nullable|date',
        ]);

        DB::transaction(function () use ($validated, $etablissementId) {
            $user = User::create([
                'prenom'           => $validated['prenom'],
                'nom'              => $validated['nom'],
                'email'            => $validated['email'],
                'telephone'        => $validated['telephone'] ?? null,
                'etablissement_id' => $etablissementId,
                'password'         => Hash::make('Kelasi2025!'),
            ]);

            $user->assignRole('enseignant');

            Enseignant::create([
                'user_id'          => $user->id,
                'etablissement_id' => $etablissementId,
                'matricule'        => $validated['matricule'] ?? null,
                'specialite'       => $validated['specialite'] ?? null,
                'diplome'          => $validated['diplome'] ?? null,
                'type_contrat'     => $validated['type_contrat'] ?? null,
                'date_embauche'    => $validated['date_embauche'] ?? null,
            ]);
        });

        return back()->with('success', 'Enseignant créé. Mot de passe provisoire : Kelasi2025!');
    }

    public function update(Request $request, User $enseignant): RedirectResponse
    {
        $this->authorize('enseignants.manage');

        abort_if($enseignant->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'prenom'        => 'required|string|max:100',
            'nom'           => 'required|string|max:100',
            'telephone'     => 'nullable|string|max:20',
            'matricule'     => 'nullable|string|max:50',
            'specialite'    => 'nullable|string|max:150',
            'diplome'       => 'nullable|string|max:150',
            'type_contrat'  => 'nullable|string|max:50',
            'date_embauche' => 'nullable|date',
        ]);

        $enseignant->update([
            'prenom'    => $validated['prenom'],
            'nom'       => $validated['nom'],
            'telephone' => $validated['telephone'] ?? null,
        ]);

        $enseignant->enseignant?->update([
            'matricule'     => $validated['matricule'] ?? null,
            'specialite'    => $validated['specialite'] ?? null,
            'diplome'       => $validated['diplome'] ?? null,
            'type_contrat'  => $validated['type_contrat'] ?? null,
            'date_embauche' => $validated['date_embauche'] ?? null,
        ]);

        return back()->with('success', 'Enseignant mis à jour.');
    }

    public function destroy(User $enseignant): RedirectResponse
    {
        $this->authorize('enseignants.manage');

        abort_if($enseignant->etablissement_id !== auth()->user()->etablissement_id, 403);

        $enseignant->enseignant?->delete();
        $enseignant->delete();

        return back()->with('success', 'Enseignant supprimé.');
    }

    // ─── Affectations ─────────────────────────────────────────────────────────

    public function storeAffectation(Request $request, User $enseignant): RedirectResponse
    {
        $this->authorize('enseignants.manage');

        $etablissementId = auth()->user()->etablissement_id;
        abort_if($enseignant->etablissement_id !== $etablissementId, 403);

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'classe_id'  => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
        ]);

        // Prevent duplicate
        $exists = AffectationEnseignant::where('user_id', $enseignant->id)
            ->where('classe_id', $validated['classe_id'])
            ->where('matiere_id', $validated['matiere_id'])
            ->where('annee_scolaire_id', $anneeActive->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['affectation' => 'Cette affectation existe déjà.']);
        }

        AffectationEnseignant::create([
            'user_id'           => $enseignant->id,
            'classe_id'         => $validated['classe_id'],
            'matiere_id'        => $validated['matiere_id'],
            'annee_scolaire_id' => $anneeActive->id,
        ]);

        return back()->with('success', 'Affectation ajoutée.');
    }

    public function destroyAffectation(User $enseignant, AffectationEnseignant $affectation): RedirectResponse
    {
        $this->authorize('enseignants.manage');

        abort_if($enseignant->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($affectation->user_id !== $enseignant->id, 403);

        $affectation->delete();

        return back()->with('success', 'Affectation supprimée.');
    }
}
