<?php

namespace App\Http\Controllers\People;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InscriptionController extends Controller
{
    public function store(Request $request, Eleve $eleve): RedirectResponse
    {
        $this->authorize('inscriptions.create');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'         => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'date_inscription'  => 'required|date',
            'observations'      => 'nullable|string',
        ]);

        // Verify classe and annee belong to same etablissement
        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        AnneeScolaire::where('id', $validated['annee_scolaire_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        // Check no existing active inscription this year
        $existing = Inscription::where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->first();

        if ($existing) {
            return back()->with('error', 'Cet élève est déjà inscrit pour cette année scolaire.');
        }

        // Generate numero_ordre
        $count = Inscription::where('classe_id', $validated['classe_id'])
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->count() + 1;

        Inscription::create([
            ...$validated,
            'eleve_id'     => $eleve->id,
            'statut'       => 'active',
            'numero_ordre' => str_pad($count, 3, '0', STR_PAD_LEFT),
            'user_id'      => auth()->id(),
        ]);

        return back()->with('success', 'Élève inscrit avec succès.');
    }

    public function update(Request $request, Eleve $eleve, Inscription $inscription): RedirectResponse
    {
        $this->authorize('inscriptions.edit');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($inscription->eleve_id !== $eleve->id, 403);

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'    => 'required|exists:classes,id',
            'observations' => 'nullable|string',
        ]);

        Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $inscription->update($validated);
        return back()->with('success', 'Inscription mise à jour.');
    }

    public function cancel(Eleve $eleve, Inscription $inscription): RedirectResponse
    {
        $this->authorize('inscriptions.cancel');
        abort_if($eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($inscription->eleve_id !== $eleve->id, 403);

        $inscription->update(['statut' => 'annulee']);
        return back()->with('success', 'Inscription annulée.');
    }
}
