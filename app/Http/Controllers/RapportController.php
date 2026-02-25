<?php

namespace App\Http\Controllers;

use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Paiement;
use App\Domains\People\Models\Absence;
use App\Domains\People\Models\Inscription;
use App\Exports\AbsencesExport;
use App\Exports\ElevesExport;
use App\Exports\FacturesExport;
use App\Exports\PaiementsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class RapportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('rapports.view');

        $user            = auth()->user();
        $etablissementId = $user->etablissement_id;

        // Resolve année (filtre ou active)
        $anneeId = $request->query('annee_id');
        if ($anneeId) {
            $annee = AnneeScolaire::where('id', $anneeId)
                ->where('etablissement_id', $etablissementId)
                ->first();
        } else {
            $annee = AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('statut', 'active')
                ->first();
        }

        $annees = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->orderByDesc('date_debut')
            ->get(['id', 'code', 'statut']);

        if (! $annee) {
            return Inertia::render('Rapports/Index', [
                'finance'    => null,
                'academique' => null,
                'alertes'    => null,
                'annees'     => $annees,
                'filters'    => ['annee_id' => null],
            ]);
        }

        $classeIds = Classe::where('annee_scolaire_id', $annee->id)
            ->where('etablissement_id', $etablissementId)
            ->pluck('id');

        // ─── Finance KPIs ──────────────────────────────────────────────────────
        $totalFacture = Facture::where('annee_scolaire_id', $annee->id)
            ->whereNotIn('statut', ['brouillon', 'annulee'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->sum('montant_du');

        $totalEncaisse = Paiement::where('statut', 'valide')
            ->whereHas('facture', fn ($q) => $q->where('annee_scolaire_id', $annee->id)
                ->whereHas('eleve', fn ($q2) => $q2->where('etablissement_id', $etablissementId))
            )
            ->sum('montant');

        $montantImpayes = Facture::where('annee_scolaire_id', $annee->id)
            ->whereIn('statut', ['emise', 'partielle'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->selectRaw('SUM(montant_du - montant_paye) as solde')
            ->value('solde') ?? 0;

        $tauxRecouvrement = $totalFacture > 0
            ? round((float) $totalEncaisse / (float) $totalFacture * 100, 1)
            : 0;

        // ─── Academic KPIs ─────────────────────────────────────────────────────
        $totalInscrits = Inscription::where('annee_scolaire_id', $annee->id)
            ->where('statut', 'active')
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->count();

        $bulletinsGeneres = Bulletin::where('annee_scolaire_id', $annee->id)
            ->whereIn('statut', ['valide', 'verrouille'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->count();

        $absencesMois = Absence::where('annee_scolaire_id', $annee->id)
            ->whereMonth('date_absence', now()->month)
            ->whereYear('date_absence', now()->year)
            ->where('justifiee', false)
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->count();

        $evalsEnAttente = Evaluation::whereIn('classe_id', $classeIds)
            ->whereIn('statut', ['brouillon', 'soumis'])
            ->count();

        // ─── Alertes ───────────────────────────────────────────────────────────
        $alertesImpayes = Facture::where('annee_scolaire_id', $annee->id)
            ->whereIn('statut', ['emise', 'partielle'])
            ->where('date_echeance', '<', now()->toDateString())
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->with(['eleve', 'inscription.classe'])
            ->orderBy('date_echeance')
            ->limit(10)
            ->get()
            ->map(fn ($f) => [
                'facture_id'     => $f->id,
                'eleve_nom'      => trim(($f->eleve?->prenom ?? '') . ' ' . ($f->eleve?->nom ?? '')),
                'classe'         => $f->inscription?->classe?->libelle ?? '—',
                'montant_du'     => (float) $f->montant_du,
                'montant_paye'   => (float) $f->montant_paye,
                'montant_restant'=> (float) ($f->montant_du - $f->montant_paye),
                'statut'         => $f->statut,
                'date_echeance'  => $f->date_echeance?->format('d/m/Y'),
                'jours_retard'   => max(0, now()->diffInDays($f->date_echeance, false) * -1),
            ]);

        // Absentéisme : élèves avec > 5 absences non justifiées ce mois
        $alertesAbsenteisme = Absence::where('annee_scolaire_id', $annee->id)
            ->whereMonth('date_absence', now()->month)
            ->whereYear('date_absence', now()->year)
            ->where('justifiee', false)
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->selectRaw('eleve_id, COUNT(*) as nb_absences')
            ->groupBy('eleve_id')
            ->having('nb_absences', '>', 5)
            ->with('eleve.inscriptions.classe')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'eleve_id'    => $row->eleve_id,
                'eleve_nom'   => trim(($row->eleve?->prenom ?? '') . ' ' . ($row->eleve?->nom ?? '')),
                'classe'      => $row->eleve?->inscriptions
                    ->where('annee_scolaire_id', $annee->id)
                    ->first()?->classe?->libelle ?? '—',
                'nb_absences' => $row->nb_absences,
            ]);

        $alertesRetardsSaisie = Evaluation::whereIn('classe_id', $classeIds)
            ->whereIn('statut', ['brouillon', 'soumis'])
            ->where('date_eval', '<', now()->subDays(7)->toDateString())
            ->with(['classe', 'matiere'])
            ->orderBy('date_eval')
            ->limit(10)
            ->get()
            ->map(fn ($e) => [
                'id'          => $e->id,
                'libelle'     => $e->libelle,
                'classe'      => $e->classe?->libelle ?? '—',
                'matiere'     => $e->matiere?->libelle ?? '—',
                'statut'      => $e->statut,
                'jours_retard'=> max(0, now()->diffInDays($e->date_eval, false) * -1),
            ]);

        return Inertia::render('Rapports/Index', [
            'finance' => [
                'total_facture'    => (float) $totalFacture,
                'total_encaisse'   => (float) $totalEncaisse,
                'montant_impayes'  => (float) $montantImpayes,
                'taux_recouvrement'=> $tauxRecouvrement,
            ],
            'academique' => [
                'total_inscrits'    => $totalInscrits,
                'bulletins_generes' => $bulletinsGeneres,
                'absences_mois'     => $absencesMois,
                'evals_en_attente'  => $evalsEnAttente,
            ],
            'alertes' => [
                'impayes'       => $alertesImpayes,
                'absenteisme'   => $alertesAbsenteisme,
                'retards_saisie'=> $alertesRetardsSaisie,
            ],
            'annees'  => $annees,
            'filters' => ['annee_id' => $annee->id],
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('rapports.export');

        $validated = $request->validate([
            'type' => 'required|in:eleves,financier,paiements,absences',
        ]);

        $user            = auth()->user();
        $etablissementId = $user->etablissement_id;

        $anneeId = $request->query('annee_id');
        if ($anneeId) {
            $annee = AnneeScolaire::where('id', $anneeId)
                ->where('etablissement_id', $etablissementId)
                ->firstOrFail();
        } else {
            $annee = AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('statut', 'active')
                ->firstOrFail();
        }

        $type      = $validated['type'];
        $filename  = "rapport_{$type}_" . now()->format('Y-m-d') . '.xlsx';

        $export = match ($type) {
            'eleves'     => new ElevesExport($annee->id, $etablissementId),
            'financier'  => new FacturesExport($annee->id, $etablissementId),
            'paiements'  => new PaiementsExport($annee->id, $etablissementId),
            'absences'   => new AbsencesExport($annee->id, $etablissementId),
        };

        return Excel::download($export, $filename);
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('rapports.export');

        $validated = $request->validate([
            'type' => 'required|in:financier',
        ]);

        $user            = auth()->user();
        $etablissementId = $user->etablissement_id;

        $anneeId = $request->query('annee_id');
        if ($anneeId) {
            $annee = AnneeScolaire::where('id', $anneeId)
                ->where('etablissement_id', $etablissementId)
                ->firstOrFail();
        } else {
            $annee = AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('statut', 'active')
                ->firstOrFail();
        }

        $etablissement = $user->etablissement;

        $logoBase64 = null;
        if ($etablissement?->logo) {
            $path = storage_path('app/public/' . $etablissement->logo);
            if (file_exists($path)) {
                $logoBase64 = 'data:image/' . pathinfo($path, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        // KPIs
        $totalFacture = Facture::where('annee_scolaire_id', $annee->id)
            ->whereNotIn('statut', ['brouillon', 'annulee'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->sum('montant_du');

        $totalEncaisse = Paiement::where('statut', 'valide')
            ->whereHas('facture', fn ($q) => $q->where('annee_scolaire_id', $annee->id)
                ->whereHas('eleve', fn ($q2) => $q2->where('etablissement_id', $etablissementId))
            )
            ->sum('montant');

        $montantImpayes = Facture::where('annee_scolaire_id', $annee->id)
            ->whereIn('statut', ['emise', 'partielle'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->selectRaw('SUM(montant_du - montant_paye) as solde')
            ->value('solde') ?? 0;

        $tauxRecouvrement = $totalFacture > 0
            ? round((float) $totalEncaisse / (float) $totalFacture * 100, 1)
            : 0;

        // Top 30 impayeurs
        $impayeurs = Facture::where('annee_scolaire_id', $annee->id)
            ->whereIn('statut', ['emise', 'partielle'])
            ->whereHas('eleve', fn ($q) => $q->where('etablissement_id', $etablissementId))
            ->with(['eleve', 'inscription.classe'])
            ->orderByRaw('(montant_du - montant_paye) DESC')
            ->limit(30)
            ->get()
            ->map(fn ($f) => [
                'eleve_nom'    => trim(($f->eleve?->prenom ?? '') . ' ' . ($f->eleve?->nom ?? '')),
                'classe'       => $f->inscription?->classe?->libelle ?? '—',
                'montant_du'   => (float) $f->montant_du,
                'montant_paye' => (float) $f->montant_paye,
                'statut'       => $f->statut,
                'date_echeance'=> $f->date_echeance?->format('d/m/Y') ?? '—',
                'jours_retard' => $f->date_echeance && $f->date_echeance->lt(now())
                    ? now()->diffInDays($f->date_echeance)
                    : 0,
            ]);

        $pdf = Pdf::loadView('pdf.rapport_financier', [
            'etablissement' => $etablissement,
            'logoBase64'    => $logoBase64,
            'annee'         => $annee,
            'generePar'     => trim($user->prenom . ' ' . $user->nom),
            'kpis' => [
                'total_facture'    => (float) $totalFacture,
                'total_encaisse'   => (float) $totalEncaisse,
                'montant_impayes'  => (float) $montantImpayes,
                'taux_recouvrement'=> $tauxRecouvrement,
            ],
            'impayeurs' => $impayeurs,
        ])
        ->setPaper('a4', 'landscape')
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true);

        return $pdf->download("rapport_financier_" . now()->format('Y-m-d') . '.pdf');
    }
}
