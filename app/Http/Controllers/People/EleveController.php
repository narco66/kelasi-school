<?php

namespace App\Http\Controllers\People;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Domains\People\Models\ParentEleve;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EleveController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('eleves.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = Eleve::where('etablissement_id', $etablissementId)
            ->with(['inscriptionActive.classe:id,libelle']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('matricule', 'like', "%{$search}%");
            });
        }

        if ($statut = $request->get('statut')) {
            $query->where('statut', $statut);
        }

        if ($classeId = $request->get('classe_id')) {
            $query->whereHas('inscriptionActive', fn($q) => $q->where('classe_id', $classeId));
        }

        $eleves = $query->orderBy('nom')->orderBy('prenom')
            ->paginate(25)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        return Inertia::render('People/Eleves/Index', [
            'eleves'      => $eleves,
            'anneeActive' => $anneeActive,
            'classes'     => $classes,
            'filters'     => $request->only('search', 'statut', 'classe_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('eleves.create');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'nom'             => 'required|string|max:100',
            'prenom'          => 'required|string|max:100',
            'sexe'            => 'required|in:M,F',
            'date_naissance'  => 'nullable|date',
            'lieu_naissance'  => 'nullable|string|max:100',
            'nationalite'     => 'nullable|string|max:60',
            'adresse'         => 'nullable|string',
            'geolocalisation' => 'nullable|string|max:255',
            'statut'          => 'nullable|in:inscrit,transfere,sorti',
            'groupe_sanguin'  => 'nullable|string|max:10',
            'allergies'       => 'nullable|string',
            'handicap'        => 'nullable|string',
            'notes_medicales' => 'nullable|string',
            'photo'           => 'nullable|image|max:2048',
        ]);

        $validated['etablissement_id'] = $etablissementId;
        $validated['statut']           = $validated['statut'] ?? 'inscrit';
        $validated['matricule']        = $this->generateMatricule($etablissementId);

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')
                ->store("eleves/{$etablissementId}", 'public');
        }

        unset($validated['photo']);

        $eleve = Eleve::create($validated);

        return redirect()->route('eleves.show', $eleve)->with('success', 'Élève créé avec succès.');
    }

    public function show(Eleve $eleve): Response
    {
        $this->authorize('eleves.view');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $etablissementId = auth()->user()->etablissement_id;

        $eleve->load([
            'parents',
            'inscriptions.classe.niveau.cycle',
            'inscriptions.anneeScolaire',
        ]);

        $annees = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->orderByDesc('date_debut')
            ->get(['id', 'code', 'statut']);

        $anneeActive = $annees->firstWhere('statut', 'active');

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->with('niveau:id,libelle')
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'niveau_id'])
            : collect();

        $parents = ParentEleve::where('etablissement_id', $etablissementId)
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'telephone']);

        return Inertia::render('People/Eleves/Show', [
            'eleve'       => $eleve,
            'annees'      => $annees,
            'anneeActive' => $anneeActive,
            'classes'     => $classes,
            'allParents'  => $parents,
        ]);
    }

    public function update(Request $request, Eleve $eleve): RedirectResponse
    {
        $this->authorize('eleves.edit');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'nom'             => 'required|string|max:100',
            'prenom'          => 'required|string|max:100',
            'sexe'            => 'required|in:M,F',
            'date_naissance'  => 'nullable|date',
            'lieu_naissance'  => 'nullable|string|max:100',
            'nationalite'     => 'nullable|string|max:60',
            'adresse'         => 'nullable|string',
            'geolocalisation' => 'nullable|string|max:255',
            'statut'          => 'nullable|in:inscrit,transfere,sorti',
            'groupe_sanguin'  => 'nullable|string|max:10',
            'allergies'       => 'nullable|string',
            'handicap'        => 'nullable|string',
            'notes_medicales' => 'nullable|string',
        ]);

        $eleve->update($validated);
        return back()->with('success', 'Informations mises à jour.');
    }

    public function updatePhoto(Request $request, Eleve $eleve): RedirectResponse
    {
        $this->authorize('eleves.edit');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $request->validate(['photo' => 'required|image|max:2048']);

        if ($eleve->photo_path) {
            Storage::disk('public')->delete($eleve->photo_path);
        }

        $path = $request->file('photo')->store("eleves/{$eleve->etablissement_id}", 'public');
        $eleve->update(['photo_path' => $path]);

        return back()->with('success', 'Photo mise à jour.');
    }

    public function destroy(Eleve $eleve): RedirectResponse
    {
        $this->authorize('eleves.delete');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        if ($eleve->inscriptions()->where('statut', 'active')->exists()) {
            return back()->with('error', 'Impossible de supprimer un élève avec une inscription active.');
        }

        $eleve->delete();
        return redirect()->route('eleves.index')->with('success', 'Élève archivé.');
    }

    // ─── Parents ──────────────────────────────────────────────────────────────

    public function linkParent(Request $request, Eleve $eleve): RedirectResponse
    {
        $this->authorize('parents.manage');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'parent_id'    => 'required|exists:parents_eleves,id',
            'lien'         => 'required|in:pere,mere,tuteur,autre',
            'est_principal'  => 'boolean',
            'peut_consulter' => 'boolean',
        ]);

        // If marking as principal, demote others
        if ($validated['est_principal'] ?? false) {
            $eleve->parents()->updateExistingPivot(
                $eleve->parents->pluck('id'),
                ['est_principal' => false]
            );
        }

        $eleve->parents()->syncWithoutDetaching([
            $validated['parent_id'] => [
                'lien'           => $validated['lien'],
                'est_principal'  => $validated['est_principal'] ?? false,
                'peut_consulter' => $validated['peut_consulter'] ?? true,
            ],
        ]);

        return back()->with('success', 'Parent lié à l\'élève.');
    }

    public function unlinkParent(Eleve $eleve, ParentEleve $parent): RedirectResponse
    {
        $this->authorize('parents.manage');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $eleve->parents()->detach($parent->id);
        return back()->with('success', 'Lien parent supprimé.');
    }

    public function createAccount(Request $request, Eleve $eleve): RedirectResponse
    {
        $this->authorize('eleves.manage');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($eleve->user_id !== null, 409, 'Cet élève a déjà un compte utilisateur.');

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
        ]);

        DB::transaction(function () use ($eleve, $validated) {
            $user = User::create([
                'nom'              => $eleve->nom,
                'prenom'           => $eleve->prenom,
                'email'            => $validated['email'],
                'etablissement_id' => $eleve->etablissement_id,
                'password'         => Hash::make('Kelasi2025!'),
            ]);
            $user->assignRole('eleve');
            $eleve->update(['user_id' => $user->id]);
        });

        return back()->with('success', 'Compte créé. Mot de passe provisoire : Kelasi2025!');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function generateMatricule(int $etablissementId): string
    {
        $year  = now()->year;
        $count = Eleve::where('etablissement_id', $etablissementId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;

        return sprintf('%d-%04d', $year, $count);
    }
}
