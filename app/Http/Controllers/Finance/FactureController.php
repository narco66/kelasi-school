<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\Finance\Models\TarificationFrais;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FactureController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Facture::class);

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

        // Classes for bulk generation form
        $classes = $anneeActive
            ? Classe::where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $anneeActive->id)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        return Inertia::render('Finance/Factures/Index', [
            'factures'    => $factures,
            'anneeActive' => $anneeActive,
            'eleves'      => $eleves,
            'classes'     => $classes,
            'stats'       => $stats,
            'filters'     => $request->only('statut', 'search'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('factures.create');
        $this->authorize('create', Facture::class);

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

        [$montantTotal, $montantDu, $reference] = $this->buildFactureAmounts(
            $inscription, $validated['annee_scolaire_id'],
            $validated['montant_remise'] ?? 0, $etablissementId
        );

        $facture = Facture::create([
            'eleve_id'          => $eleve->id,
            'inscription_id'    => $inscription->id,
            'annee_scolaire_id' => $validated['annee_scolaire_id'],
            'reference'         => $reference,
            'date_emission'     => $validated['date_emission'],
            'date_echeance'     => $validated['date_echeance'] ?? null,
            'montant_total'     => $montantTotal,
            'montant_remise'    => $validated['montant_remise'] ?? 0,
            'montant_du'        => $montantDu,
            'montant_paye'      => 0,
            'statut'            => 'brouillon',
            'notes'             => $validated['notes'] ?? null,
            'user_id'           => auth()->id(),
        ]);
        $this->auditAction('finance.facture.create', $facture, null, $facture->toArray());

        return redirect()->route('factures.show', $facture)
            ->with('success', "Facture {$reference} créée.");
    }

    public function show(Facture $facture): Response
    {
        $this->authorize('view', $facture);
        $facture->loadMissing('eleve');

        $facture->load([
            'eleve',
            'inscription.classe.niveau',
            'anneeScolaire',
            'user:id,nom,prenom',
            'paiements.encaisseur:id,nom,prenom',  // all paiements (valide + annule)
        ]);

        $tarifications = $this->tarificationsForFacture($facture);

        $canCancelPaiement = auth()->user()->can('paiements.annuler');

        return Inertia::render('Finance/Factures/Show', [
            'facture'           => $facture,
            'tarifications'     => $tarifications,
            'canCancelPaiement' => $canCancelPaiement,
        ]);
    }

    public function emit(Facture $facture): RedirectResponse
    {
        $this->authorize('emit', $facture);

        $this->authorize('view', $facture);
        $facture->loadMissing('eleve');
        abort_if($facture->statut !== 'brouillon', 422, 'Statut invalide.');

        $old = $facture->toArray();
        $facture->update(['statut' => 'emise']);
        $this->auditAction('finance.facture.emit', $facture, $old, $facture->fresh()->toArray());

        return back()->with('success', 'Facture émise.');
    }

    public function cancel(Facture $facture): RedirectResponse
    {
        $this->authorize('cancel', $facture);

        $this->authorize('download', $facture);
        $facture->loadMissing('eleve');
        abort_if($facture->statut === 'payee', 422, 'Impossible d\'annuler une facture payée.');

        $old = $facture->toArray();
        $facture->update(['statut' => 'annulee']);
        $this->auditAction('finance.facture.cancel', $facture, $old, $facture->fresh()->toArray());

        return back()->with('success', 'Facture annulée.');
    }

    // ─── PDF facture ──────────────────────────────────────────────────────────

    public function pdf(Facture $facture): mixed
    {
        $this->authorize('view', $facture);
        $facture->loadMissing('eleve');

        $facture->load([
            'eleve',
            'inscription.classe.niveau',
            'anneeScolaire',
            'user:id,nom,prenom',
            'paiements.encaisseur:id,nom,prenom',
        ]);

        $tarifications = $this->tarificationsForFacture($facture);
        $etablissement = Etablissement::find(auth()->user()->etablissement_id);

        $logoBase64 = null;
        if ($etablissement?->logo) {
            $path = storage_path('app/public/' . $etablissement->logo);
            if (file_exists($path)) {
                $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        $pdf = Pdf::loadView('pdf.facture', [
            'facture'       => $facture,
            'tarifications' => $tarifications,
            'etablissement' => $etablissement,
            'logoBase64'    => $logoBase64,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true);

        $filename = 'facture_' . $facture->reference . '.pdf';
        return $pdf->download($filename);
    }

    // ─── PDF reçu ─────────────────────────────────────────────────────────────

    public function recuPdf(Paiement $paiement): mixed
    {
        $this->authorize('viewReceipt', $paiement);

        $paiement->load([
            'facture.eleve',
            'facture.inscription.classe',
            'facture.anneeScolaire',
            'encaisseur:id,nom,prenom',
        ]);

        $etablissement = Etablissement::find(auth()->user()->etablissement_id);

        $logoBase64 = null;
        if ($etablissement?->logo) {
            $path = storage_path('app/public/' . $etablissement->logo);
            if (file_exists($path)) {
                $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        $pdf = Pdf::loadView('pdf.recu', [
            'paiement'      => $paiement,
            'etablissement' => $etablissement,
            'logoBase64'    => $logoBase64,
        ])
        ->setPaper([0, 0, 419.53, 595.28], 'portrait')  // A5
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true);

        $filename = 'recu_' . $paiement->numero_recu . '.pdf';
        return $pdf->download($filename);
    }

    // ─── Paiements ────────────────────────────────────────────────────────────

    public function storePaiement(Request $request, Facture $facture): RedirectResponse
    {
        $this->authorize('encaisser', $facture);

        $this->authorize('view', $facture);
        $facture->loadMissing('eleve');
        abort_if(!in_array($facture->statut, ['emise', 'partielle']), 422, 'La facture ne peut pas recevoir de paiement dans son état actuel.');

        $validated = $request->validate([
            'montant'           => 'required|numeric|min:0.01|max:' . $facture->solde,
            'mode'              => 'required|in:cash,mobile_money,carte,virement,cheque',
            'date_paiement'     => 'required|date',
            'reference_externe' => 'nullable|string|max:100',
            'notes'             => 'nullable|string|max:500',
        ]);

        $numero = 'REC-' . now()->format('Ymd') . '-' . str_pad(Paiement::count() + 1, 4, '0', STR_PAD_LEFT);

        $oldFacture = $facture->toArray();
        $paiement = Paiement::create([
            ...$validated,
            'facture_id'         => $facture->id,
            'numero_recu'        => $numero,
            'statut'             => 'valide',
            'user_encaisseur_id' => auth()->id(),
        ]);
        $this->auditAction('finance.paiement.create', $paiement, null, $paiement->toArray());

        $this->recomputeFacture($facture);
        $this->auditAction('finance.facture.recompute_after_payment', $facture, $oldFacture, $facture->fresh()->toArray());

        return back()->with('success', "Paiement enregistré. Reçu n° {$numero}.");
    }

    public function cancelPaiement(Facture $facture, Paiement $paiement): RedirectResponse
    {
        $this->authorize('cancelPaiement', $facture);

        $this->authorize('view', $facture);
        $this->authorize('view', $paiement);
        $facture->loadMissing('eleve');
        abort_if($paiement->facture_id !== $facture->id, 403);
        abort_if($paiement->statut !== 'valide', 422, 'Ce paiement ne peut pas être annulé.');

        $oldPaiement = $paiement->toArray();
        $oldFacture = $facture->toArray();
        $paiement->update(['statut' => 'annule']);
        $this->auditAction('finance.paiement.cancel', $paiement, $oldPaiement, $paiement->fresh()->toArray());

        $this->recomputeFacture($facture);
        $this->auditAction('finance.facture.recompute_after_cancel_payment', $facture, $oldFacture, $facture->fresh()->toArray());

        return back()->with('success', 'Paiement annulé. La facture a été mise à jour.');
    }

    // ─── Génération en lot ────────────────────────────────────────────────────

    public function generateBulk(Request $request): RedirectResponse
    {
        $this->authorize('generateBulk', Facture::class);
        $this->authorize('create', Facture::class);

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'classe_id'      => 'required|exists:classes,id',
            'date_emission'  => 'required|date',
            'date_echeance'  => 'nullable|date|after_or_equal:date_emission',
            'montant_remise' => 'nullable|numeric|min:0',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();
        $this->authorize('view', $classe);

        // All active inscriptions for this class
        $inscriptions = Inscription::where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeActive->id)
            ->where('statut', 'active')
            ->with('eleve')
            ->get();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($inscriptions, $anneeActive, $validated, $etablissementId, &$created, &$skipped) {
            foreach ($inscriptions as $inscription) {
                // Skip if invoice already exists for this student in this year
                $exists = Facture::where('eleve_id', $inscription->eleve_id)
                    ->where('annee_scolaire_id', $anneeActive->id)
                    ->whereNotIn('statut', ['annulee'])
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                [$montantTotal, $montantDu, $reference] = $this->buildFactureAmounts(
                    $inscription, $anneeActive->id,
                    $validated['montant_remise'] ?? 0, $etablissementId
                );

                Facture::create([
                    'eleve_id'          => $inscription->eleve_id,
                    'inscription_id'    => $inscription->id,
                    'annee_scolaire_id' => $anneeActive->id,
                    'reference'         => $reference,
                    'date_emission'     => $validated['date_emission'],
                    'date_echeance'     => $validated['date_echeance'] ?? null,
                    'montant_total'     => $montantTotal,
                    'montant_remise'    => $validated['montant_remise'] ?? 0,
                    'montant_du'        => $montantDu,
                    'montant_paye'      => 0,
                    'statut'            => 'brouillon',
                    'user_id'           => auth()->id(),
                ]);

                $created++;
            }
        });
        $this->auditAction('finance.facture.generate_bulk', 'Facture', null, [
            'classe_id' => $classe->id,
            'annee_scolaire_id' => $anneeActive->id,
            'created' => $created,
            'skipped' => $skipped,
        ]);

        $msg = "{$created} facture(s) créée(s)";
        if ($skipped > 0) {
            $msg .= " · {$skipped} ignorée(s) (facture existante)";
        }

        return redirect()->route('factures.index')->with('success', $msg . '.');
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function tarificationsForFacture(Facture $facture): \Illuminate\Support\Collection
    {
        $tarifications = TarificationFrais::where('annee_scolaire_id', $facture->annee_scolaire_id)
            ->where(function ($q) use ($facture) {
                $q->where('classe_id', $facture->inscription->classe_id)
                  ->orWhere('niveau_id', $facture->inscription->classe->niveau_id);
            })
            ->with('frais')
            ->get();

        $dedup = collect();
        foreach ($tarifications as $t) {
            $existing = $dedup->firstWhere('frais_id', $t->frais_id);
            if (!$existing || $t->classe_id !== null) {
                $dedup = $dedup->reject(fn($x) => $x->frais_id === $t->frais_id);
                $dedup->push($t);
            }
        }

        return $dedup->values();
    }

    private function buildFactureAmounts(Inscription $inscription, int $anneeId, float $remise, int $etablissementId): array
    {
        $tarifications = TarificationFrais::where('annee_scolaire_id', $anneeId)
            ->where(function ($q) use ($inscription) {
                $q->where('classe_id', $inscription->classe_id)
                  ->orWhere('niveau_id', $inscription->classe->niveau_id);
            })
            ->with('frais')
            ->get();

        $dedup = collect();
        foreach ($tarifications as $t) {
            $existing = $dedup->firstWhere('frais_id', $t->frais_id);
            if (!$existing || $t->classe_id !== null) {
                $dedup = $dedup->reject(fn($x) => $x->frais_id === $t->frais_id);
                $dedup->push($t);
            }
        }

        $montantTotal = $dedup->sum('montant');
        $montantDu    = max(0, $montantTotal - $remise);

        $count     = Facture::whereHas('eleve', fn($q) => $q->where('etablissement_id', $etablissementId))->count() + 1;
        $reference = sprintf('INV-%d-%06d', now()->year, $count);

        return [$montantTotal, $montantDu, $reference];
    }

    private function recomputeFacture(Facture $facture): void
    {
        $totalPaye = Paiement::where('facture_id', $facture->id)
            ->where('statut', 'valide')
            ->sum('montant');

        $newStatut = match (true) {
            $totalPaye <= 0                       => 'emise',
            $totalPaye >= $facture->montant_du    => 'payee',
            default                               => 'partielle',
        };

        $facture->update([
            'montant_paye' => $totalPaye,
            'statut'       => $newStatut,
        ]);
    }
}
