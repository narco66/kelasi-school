<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Niveau;
use App\Domains\Finance\Models\Frais;
use App\Domains\Finance\Models\TarificationFrais;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TarificationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('frais.view');
        $this->authorize('viewAny', Frais::class);

        $etablissementId = auth()->user()->etablissement_id;

        $fraisId    = $request->get('frais_id');
        $anneeId    = $request->get('annee_id');

        $fraisList  = Frais::where('etablissement_id', $etablissementId)->orderBy('libelle')->get(['id', 'libelle', 'code', 'periodicite']);
        $annees     = AnneeScolaire::where('etablissement_id', $etablissementId)->orderByDesc('code')->get(['id', 'code', 'statut']);
        $niveaux    = Niveau::whereHas('cycle', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->orderBy('ordre')
            ->get(['id', 'libelle']);
        $classes    = Classe::where('etablissement_id', $etablissementId)
            ->when($anneeId, fn($q) => $q->where('annee_scolaire_id', $anneeId))
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'annee_scolaire_id']);

        $tarifications = TarificationFrais::with(['frais:id,libelle', 'anneeScolaire:id,code', 'niveau:id,libelle', 'classe:id,libelle'])
            ->whereHas('frais', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->when($fraisId, fn($q) => $q->where('frais_id', $fraisId))
            ->when($anneeId, fn($q) => $q->where('annee_scolaire_id', $anneeId))
            ->orderBy('frais_id')
            ->get();

        return Inertia::render('Finance/Frais/Tarifications', [
            'fraisList'      => $fraisList,
            'annees'         => $annees,
            'niveaux'        => $niveaux,
            'classes'        => $classes,
            'tarifications'  => $tarifications,
            'filters'        => $request->only('frais_id', 'annee_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('frais.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'frais_id'          => 'required|exists:frais,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'niveau_id'         => 'nullable|exists:niveaux,id',
            'classe_id'         => 'nullable|exists:classes,id',
            'montant'           => 'required|numeric|min:0',
            'obligatoire'       => 'boolean',
        ]);

        // Ensure frais belongs to this etablissement
        $frais = Frais::where('id', $validated['frais_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();
        $this->authorize('update', $frais);

        $tarification = TarificationFrais::updateOrCreate(
            [
                'frais_id'          => $frais->id,
                'annee_scolaire_id' => $validated['annee_scolaire_id'],
                'niveau_id'         => $validated['niveau_id'] ?? null,
                'classe_id'         => $validated['classe_id'] ?? null,
            ],
            [
                'montant'    => $validated['montant'],
                'obligatoire' => $validated['obligatoire'] ?? true,
            ]
        );
        $this->auditAction('finance.tarification.upsert', $tarification, null, $tarification->fresh()->toArray());

        return back()->with('success', 'Tarification enregistrée.');
    }

    public function update(Request $request, TarificationFrais $tarification): RedirectResponse
    {
        $this->authorize('frais.manage');
        $this->authorize('view', $tarification);
        $old = $tarification->toArray();

        $validated = $request->validate([
            'montant'    => 'required|numeric|min:0',
            'obligatoire' => 'boolean',
        ]);

        $tarification->update($validated);
        $this->auditAction('finance.tarification.update', $tarification, $old, $tarification->fresh()->toArray());

        return back()->with('success', 'Tarification mise à jour.');
    }

    public function destroy(TarificationFrais $tarification): RedirectResponse
    {
        $this->authorize('frais.manage');
        $this->authorize('view', $tarification);

        $old = $tarification->toArray();
        $tarification->delete();
        $this->auditAction('finance.tarification.delete', 'TarificationFrais', $old, null);

        return back()->with('success', 'Tarification supprimée.');
    }
}
