<?php

namespace App\Http\Controllers\Core;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\Core\Models\AnneeScolaire;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnneeScolaireController extends Controller
{
    public function index(): Response
    {
        $this->authorize('annees.view');

        $annees = AnneeScolaire::where('etablissement_id', auth()->user()->etablissement_id)
            ->orderByDesc('code')
            ->withCount('classes')
            ->get();

        return Inertia::render('Core/AnneesScolaires/Index', [
            'annees' => $annees,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('annees.create');

        $validated = $request->validate([
            'code'       => 'required|string|max:20',
            'date_debut' => 'required|date',
            'date_fin'   => 'required|date|after:date_debut',
        ]);

        $validated['etablissement_id'] = auth()->user()->etablissement_id;
        $validated['statut'] = 'preparee';

        $annee = AnneeScolaire::create($validated);
        AuditLog::record('annee.create', 'AnneeScolaire', $annee->id, null, $annee->toArray());

        return back()->with('success', "Année scolaire {$annee->code} créée.");
    }

    public function update(Request $request, AnneeScolaire $anneeScolaire): RedirectResponse
    {
        $this->authorize('annees.edit');
        $this->ensureBelongsToEtab($anneeScolaire);

        $validated = $request->validate([
            'code'       => 'required|string|max:20',
            'date_debut' => 'required|date',
            'date_fin'   => 'required|date|after:date_debut',
        ]);

        $old = $anneeScolaire->toArray();
        $anneeScolaire->update($validated);
        AuditLog::record('annee.update', 'AnneeScolaire', $anneeScolaire->id, $old, $anneeScolaire->fresh()->toArray());

        return back()->with('success', 'Année scolaire mise à jour.');
    }

    public function activate(AnneeScolaire $anneeScolaire): RedirectResponse
    {
        $this->authorize('annees.activate');
        $this->ensureBelongsToEtab($anneeScolaire);

        if ($anneeScolaire->statut === 'cloturee') {
            return back()->with('error', 'Impossible d\'activer une année clôturée.');
        }

        // Désactiver toutes les autres
        AnneeScolaire::where('etablissement_id', auth()->user()->etablissement_id)
            ->where('id', '!=', $anneeScolaire->id)
            ->where('statut', 'active')
            ->update(['statut' => 'preparee']);

        $anneeScolaire->update(['statut' => 'active']);
        AuditLog::record('annee.activate', 'AnneeScolaire', $anneeScolaire->id);

        return back()->with('success', "Année {$anneeScolaire->code} activée.");
    }

    public function cloture(AnneeScolaire $anneeScolaire): RedirectResponse
    {
        $this->authorize('annees.cloture');
        $this->ensureBelongsToEtab($anneeScolaire);

        $anneeScolaire->update(['statut' => 'cloturee']);
        AuditLog::record('annee.cloture', 'AnneeScolaire', $anneeScolaire->id);

        return back()->with('success', "Année {$anneeScolaire->code} clôturée.");
    }

    private function ensureBelongsToEtab(AnneeScolaire $annee): void
    {
        abort_if($annee->etablissement_id !== auth()->user()->etablissement_id, 403);
    }
}
