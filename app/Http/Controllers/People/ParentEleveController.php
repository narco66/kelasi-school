<?php

namespace App\Http\Controllers\People;

use App\Domains\People\Models\ParentEleve;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ParentEleveController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('parents.view');

        $etablissementId = auth()->user()->etablissement_id;

        $query = ParentEleve::where('etablissement_id', $etablissementId)
            ->withCount('eleves');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $parents = $query->orderBy('nom')->orderBy('prenom')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('People/Parents/Index', [
            'parents' => $parents,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('parents.manage');

        $validated = $request->validate([
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'telephone'  => 'nullable|string|max:30',
            'telephone2' => 'nullable|string|max:30',
            'email'      => 'nullable|email|max:150',
            'adresse'    => 'nullable|string',
            'profession' => 'nullable|string|max:100',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;

        $parent = ParentEleve::create($validated);
        return back()->with('success', 'Parent créé avec succès.');
    }

    public function update(Request $request, ParentEleve $parent): RedirectResponse
    {
        $this->authorize('parents.manage');
        abort_if($parent->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'telephone'  => 'nullable|string|max:30',
            'telephone2' => 'nullable|string|max:30',
            'email'      => 'nullable|email|max:150',
            'adresse'    => 'nullable|string',
            'profession' => 'nullable|string|max:100',
        ]);

        $parent->update($validated);
        return back()->with('success', 'Parent mis à jour.');
    }

    public function destroy(ParentEleve $parent): RedirectResponse
    {
        $this->authorize('parents.manage');
        abort_if($parent->etablissement_id !== auth()->user()->etablissement_id, 403);

        // Detach from all eleves before deletion
        $parent->eleves()->detach();
        $parent->delete();

        return back()->with('success', 'Parent supprimé.');
    }

    public function createAccount(ParentEleve $parent): RedirectResponse
    {
        $this->authorize('parents.manage');
        abort_if($parent->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($parent->user_id !== null, 409, 'Ce parent a déjà un compte utilisateur.');
        abort_if(empty($parent->email), 422, 'Ce parent n\'a pas d\'adresse email enregistrée.');

        DB::transaction(function () use ($parent) {
            $user = User::create([
                'nom'              => $parent->nom,
                'prenom'           => $parent->prenom,
                'email'            => $parent->email,
                'etablissement_id' => $parent->etablissement_id,
                'password'         => Hash::make('Kelasi2025!'),
            ]);
            $user->assignRole('parent');
            $parent->update(['user_id' => $user->id]);
        });

        return back()->with('success', 'Compte créé. Mot de passe provisoire : Kelasi2025!');
    }
}
