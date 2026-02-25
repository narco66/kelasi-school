<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Finance\Models\Caisse;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CaisseController extends Controller
{
    public function index(): Response
    {
        $this->authorize('caisse.view');
        $this->authorize('viewAny', Caisse::class);

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        // Session du jour
        $caisseDuJour = Caisse::where('etablissement_id', $etablissementId)
            ->where('date_ouverture', today())
            ->with(['ouvreur:id,nom,prenom', 'fermeur:id,nom,prenom'])
            ->first();

        // Paiements du jour (session ouverte ou date_paiement = today)
        $paiements = collect();
        $statsByMode = [];

        if ($caisseDuJour) {
            $paiements = $this->paiementsDuSession($caisseDuJour, $etablissementId);
            $statsByMode = $paiements->groupBy('mode')->map(fn($g) => $g->sum('montant'))->toArray();
        }

        // Historique (10 dernières sessions)
        $sessions = Caisse::where('etablissement_id', $etablissementId)
            ->with(['ouvreur:id,nom,prenom', 'fermeur:id,nom,prenom'])
            ->orderByDesc('date_ouverture')
            ->paginate(10);

        return Inertia::render('Finance/Caisse/Index', [
            'caisseDuJour' => $caisseDuJour,
            'paiements'    => $paiements->values(),
            'statsByMode'  => $statsByMode,
            'sessions'     => $sessions,
            'anneeActive'  => $anneeActive,
            'canOuvrir'    => auth()->user()->can('caisse.ouvrir'),
            'canFermer'    => auth()->user()->can('caisse.fermer'),
        ]);
    }

    public function ouvrir(Request $request): RedirectResponse
    {
        $this->authorize('open', Caisse::class);

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->firstOrFail();

        // Block if already open today
        $existing = Caisse::where('etablissement_id', $etablissementId)
            ->where('date_ouverture', today())
            ->first();

        if ($existing) {
            return back()->with('error', 'Une caisse est déjà ouverte pour aujourd\'hui.');
        }

        $validated = $request->validate([
            'montant_ouverture' => 'required|numeric|min:0',
            'notes'             => 'nullable|string|max:500',
        ]);

        $caisse = Caisse::create([
            'etablissement_id'  => $etablissementId,
            'annee_scolaire_id' => $anneeActive->id,
            'date_ouverture'    => today(),
            'montant_ouverture' => $validated['montant_ouverture'],
            'statut'            => 'ouverte',
            'notes'             => $validated['notes'] ?? null,
            'user_ouvreur_id'   => auth()->id(),
        ]);
        $this->auditAction('finance.caisse.open', $caisse, null, $caisse->toArray());

        return back()->with('success', 'Caisse ouverte avec succès.');
    }

    public function fermer(Request $request, Caisse $caisse): RedirectResponse
    {
        $this->authorize('close', $caisse);

        $this->authorize('view', $caisse);
        $old = $caisse->toArray();
        abort_if($caisse->statut !== 'ouverte', 422, 'Cette caisse est déjà fermée.');

        $validated = $request->validate([
            'montant_fermeture' => 'required|numeric|min:0',
            'notes'             => 'nullable|string|max:500',
        ]);

        $caisse->update([
            'statut'            => 'fermee',
            'date_fermeture'    => today(),
            'montant_fermeture' => $validated['montant_fermeture'],
            'notes'             => ($caisse->notes ? $caisse->notes . "\n" : '') . ($validated['notes'] ?? ''),
            'user_fermeur_id'   => auth()->id(),
        ]);
        $this->auditAction('finance.caisse.close', $caisse, $old, $caisse->fresh()->toArray());

        return redirect()->route('caisse.rapport', $caisse)
            ->with('success', 'Caisse fermée. Rapport disponible.');
    }

    public function rapport(Caisse $caisse): mixed
    {
        $this->authorize('report', $caisse);

        $caisse->load(['ouvreur:id,nom,prenom', 'fermeur:id,nom,prenom']);

        $etablissementId = auth()->user()->etablissement_id;
        $etablissement   = Etablissement::find($etablissementId);

        $paiements = $this->paiementsDuSession($caisse, $etablissementId);

        $statsByMode = $paiements->groupBy('mode')
            ->map(fn($g) => ['count' => $g->count(), 'total' => $g->sum('montant')])
            ->toArray();

        $totalEncaisse = $paiements->sum('montant');

        // Écart (cash uniquement : ouverture + cash encaissé − fermeture comptée)
        $totalCash   = $paiements->where('mode', 'cash')->sum('montant');
        $ecart        = $caisse->montant_fermeture !== null
            ? ($caisse->montant_ouverture + $totalCash) - $caisse->montant_fermeture
            : null;

        $logoBase64 = null;
        if ($etablissement?->logo) {
            $path = storage_path('app/public/' . $etablissement->logo);
            if (file_exists($path)) {
                $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        $pdf = Pdf::loadView('pdf.caisse_rapport', [
            'caisse'         => $caisse,
            'etablissement'  => $etablissement,
            'logoBase64'     => $logoBase64,
            'paiements'      => $paiements,
            'statsByMode'    => $statsByMode,
            'totalEncaisse'  => $totalEncaisse,
            'ecart'          => $ecart,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true);

        $filename = 'caisse_' . $caisse->date_ouverture->format('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function paiementsDuSession(Caisse $caisse, int $etablissementId): \Illuminate\Support\Collection
    {
        $dateFin = $caisse->date_fermeture ?? today();

        return Paiement::where('statut', 'valide')
            ->whereBetween('date_paiement', [$caisse->date_ouverture, $dateFin])
            ->whereHas('facture.eleve', fn($q) => $q->where('etablissement_id', $etablissementId))
            ->with([
                'facture.eleve:id,nom,prenom',
                'encaisseur:id,nom,prenom',
            ])
            ->orderBy('date_paiement')
            ->orderBy('created_at')
            ->get();
    }
}
