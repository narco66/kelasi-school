<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\Finance\Models\TarificationFrais;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FactureController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('factures.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = Facture::with(['eleve:id,nom,prenom,matricule', 'anneeScolaire:id,code'])
            ->whereHas('eleve', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($anneeActive) {
            $query->where('annee_scolaire_id', $anneeActive->id);
        }
        if ($statut = $request->get('statut')) {
            $query->where('statut', $statut);
        }
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('eleve', fn($eq) => $eq
                      ->where('nom', 'like', "%{$search}%")
                      ->orWhere('prenom', 'like', "%{$search}%")
                      ->orWhere('matricule', 'like', "%{$search}%")
                  );
            });
        }

        $factures = $query->orderByDesc('date_emission')
            ->paginate(25)
            ->withQueryString();

        // Stats
        $statsQuery = Facture::whereHas('eleve', fn($q) => $q->where('etablissement_id', $etablissementId));
        if ($anneeActive) {
            $statsQuery->where('annee_scolaire_id', $anneeActive->id);
        }
        $stats = $statsQuery->whereIn('statut', ['emise', 'partielle', 'payee'])
            ->selectRaw('SUM(montant_du) as total_du, SUM(montant_paye) as total_paye')
            ->first();

        // Élèves for the create form
        $eleves = Eleve::where('etablissement_id', $etablissementId)
            ->whereHas('inscriptions', fn($q) => $anneeActive
                ? $q->where('annee_scolaire_id', $anneeActive->id)->where('statut', 'active')
                : $q->where('statut', 'active')
            )
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'matricule']);

        return Inertia::render('Finance/Factures/Index', [
            'factures'    => $factures,
            'anneeActive' => $anneeActive,
            'eleves'      => $eleves,
            'stats'       => $stats,
            'filters'     => $request->only('statut', 'search'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('factures.create');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'eleve_id'          => 'required|exists:eleves,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'date_emission'     => 'required|date',
            'date_echeance'     => 'nullable|date|after_or_equal:date_emission',
            'montant_remise'    => 'nullable|numeric|min:0',
            'notes'             => 'nullable|string|max:500',
        ]);

        $eleve = Eleve::where('id', $validated['eleve_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $inscription = Inscription::where('eleve_id', $eleve->id)
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->where('statut', 'active')
            ->firstOrFail();

        // Compute total from tarifications (prefer classe-level over niveau-level)
        $tarifications = TarificationFrais::where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->where(function ($q) use ($inscription) {
                $q->where('classe_id', $inscription->classe_id)
                  ->orWhere('niveau_id', $inscription->classe->niveau_id);
            })
            ->with('frais')
            ->get();

        $dedupTarifs = collect();
        foreach ($tarifications as $t) {
            $existing = $dedupTarifs->firstWhere('frais_id', $t->frais_id);
            if (!$existing || $t->classe_id !== null) {
                $dedupTarifs = $dedupTarifs->reject(fn($x) => $x->frais_id === $t->frais_id);
                $dedupTarifs->push($t);
            }
        }

        $montantTotal  = $dedupTarifs->sum('montant');
        $montantRemise = $validated['montant_remise'] ?? 0;
        $montantDu     = max(0, $montantTotal - $montantRemise);

        // Reference: INV-YYYY-NNNNNN
        $count     = Facture::whereHas('eleve', fn($q) => $q->where('etablissement_id', $etablissementId))->count() + 1;
        $reference = sprintf('INV-%d-%06d', now()->year, $count);

        $facture = Facture::create([
            'eleve_id'          => $eleve->id,
            'inscription_id'    => $inscription->id,
            'annee_scolaire_id' => $validated['annee_scolaire_id'],
            'reference'         => $reference,
            'date_emission'     => $validated['date_emission'],
            'date_echeance'     => $validated['date_echeance'] ?? null,
            'montant_total'     => $montantTotal,
            'montant_remise'    => $montantRemise,
            'montant_du'        => $montantDu,
            'montant_paye'      => 0,
            'statut'            => 'brouillon',
            'notes'             => $validated['notes'] ?? null,
            'user_id'           => auth()->id(),
        ]);

        return redirect()->route('factures.show', $facture)
            ->with('success', "Facture {$reference} créée.");
    }

    public function show(Facture $facture): Response
    {
        $this->authorize('factures.view');

        $facture->loadMissing('eleve');
        abort_if($facture->eleve->etablissement_id !== auth()->user()->etablissement_id, 403);

        $facture->load([
            'eleve',
            'inscription.classe.niveau',
            'anneeScolaire',
            'user:id,nom,prenom',
            'paiements.encaisseur:id,nom,prenom',
        ]);

        // Tarification details for this invoice
        $tarifications = TarificationFrais::where('annee_scolaire_id', $facture->annee_scolaire_id)
            ->where(function ($q) use ($facture) {
                $q->where('classe_id', $facture->inscription->classe_id)
                  ->orWhere('niveau_id', $facture->inscription->classe->niveau_id);
            })
            ->with('frais')
            ->get();

        $dedupTarifs = collect();
        foreach ($tarifications as $t) {
            $existing = $dedupTarifs->firstWhere('frais_id', $t->frais_id);
            if (!$existing || $t->classe_id !== null) {
                $dedupTarifs = $dedupTarifs->reject(fn($x) => $x->frais_id === $t->frais_id);
                $dedupTarifs->push($t);
            }
        }

        return Inertia::render('Finance/Factures/Show', [
            'facture'      => $facture,
            'tarifications' => $dedupTarifs->values(),
        ]);
    }

    public function emit(Facture $facture): RedirectResponse
    {
        $this->authorize('factures.edit');

        $facture->loadMissing('eleve');
        abort_if($facture->eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($facture->statut !== 'brouillon', 422, 'Statut invalide.');

        $facture->update(['statut' => 'emise']);

        return back()->with('success', 'Facture émise.');
    }

    public function cancel(Facture $facture): RedirectResponse
    {
        $this->authorize('factures.annuler');

        $facture->loadMissing('eleve');
        abort_if($facture->eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if($facture->statut === 'payee', 422, 'Impossible d\'annuler une facture payée.');

        $facture->update(['statut' => 'annulee']);

        return back()->with('success', 'Facture annulée.');
    }

    // ─── Paiements ────────────────────────────────────────────────────────────

    public function storePaiement(Request $request, Facture $facture): RedirectResponse
    {
        $this->authorize('paiements.encaisser');

        $facture->loadMissing('eleve');
        abort_if($facture->eleve->etablissement_id !== auth()->user()->etablissement_id, 403);
        abort_if(!in_array($facture->statut, ['emise', 'partielle']), 422, 'La facture ne peut pas recevoir de paiement dans son état actuel.');

        $validated = $request->validate([
            'montant'             => 'required|numeric|min:0.01|max:' . $facture->solde,
            'mode'                => 'required|in:cash,mobile_money,carte,virement,cheque',
            'date_paiement'       => 'required|date',
            'reference_externe'   => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:500',
        ]);

        $numero = 'REC-' . now()->format('Ymd') . '-' . str_pad(Paiement::count() + 1, 4, '0', STR_PAD_LEFT);

        Paiement::create([
            ...$validated,
            'facture_id'          => $facture->id,
            'numero_recu'         => $numero,
            'statut'              => 'valide',
            'user_encaisseur_id'  => auth()->id(),
        ]);

        // Update facture totals
        $totalPaye = Paiement::where('facture_id', $facture->id)->where('statut', 'valide')->sum('montant');
        $newStatut = $totalPaye >= $facture->montant_du ? 'payee' : 'partielle';

        $facture->update([
            'montant_paye' => $totalPaye,
            'statut'       => $newStatut,
        ]);

        return back()->with('success', "Paiement enregistré. Reçu n° {$numero}.");
    }
}
