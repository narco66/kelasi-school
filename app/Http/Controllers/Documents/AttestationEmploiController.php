<?php

namespace App\Http\Controllers\Documents;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Documents\Models\AttestationEmploi;
use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Models\DocumentHistorique;
use App\Domains\Documents\Models\TypeDocument;
use App\Domains\Documents\Services\DocumentNumberingService;
use App\Domains\Documents\Services\DocumentSecurityService;
use App\Domains\Documents\Services\DocumentWorkflowService;
use App\Domains\Documents\Services\PdfDocumentExporter;
use App\Domains\People\Models\Enseignant;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttestationEmploiController extends Controller
{
    public function __construct(
        private readonly DocumentNumberingService $numbering,
        private readonly DocumentSecurityService  $security,
        private readonly DocumentWorkflowService  $workflow,
        private readonly PdfDocumentExporter      $exporter,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('attestations.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')->first();

        $query = AttestationEmploi::with([
                'document:id,numero,statut,created_at,date_validation,created_by',
                'document.createdBy:id,prenom,nom',
                'enseignant:id,user_id,matricule,specialite',
                'enseignant.user:id,nom,prenom',
            ])
            ->whereHas('document', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($statut = $request->get('statut')) {
            $query->whereHas('document', fn($q) => $q->where('statut', $statut));
        }

        $attestations = $query->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        // Liste des enseignants actifs pour le formulaire
        $enseignants = Enseignant::where('etablissement_id', $etablissementId)
            ->whereHas('user', fn($q) => $q->where('statut', 'actif'))
            ->with('user:id,nom,prenom,statut')
            ->get(['id', 'user_id', 'matricule', 'specialite', 'type_contrat'])
            ->sortBy(fn($e) => $e->nom)
            ->values();

        return Inertia::render('Documents/Attestations/EmploiIndex', [
            'attestations' => $attestations,
            'enseignants'  => $enseignants,
            'anneeActive'  => $anneeActive,
            'filters'      => $request->only('statut'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('attestations.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'enseignant_id'  => 'required|exists:enseignants,id',
            'periode_debut'  => 'nullable|date',
            'periode_fin'    => 'nullable|date|after_or_equal:periode_debut',
            'fonction'       => 'nullable|string|max:200',
            'discipline'     => 'nullable|string|max:200',
            'type_contrat'   => 'nullable|string|max:100',
            'valider_direct' => 'boolean',
        ]);

        $enseignant = Enseignant::where('id', $validated['enseignant_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')->first();

        $typeDoc = TypeDocument::where('etablissement_id', $etablissementId)
            ->where('code', 'AE')->firstOrFail();

        DB::transaction(function () use ($validated, $etablissementId, $anneeActive, $typeDoc, $enseignant) {
            $uid    = $this->security->generateUid();
            $numero = $this->numbering->next($typeDoc, $etablissementId, $anneeActive?->id);
            $hmac   = $this->security->generateHmac($uid, $numero, $typeDoc->code);

            $modele = $typeDoc->modeleActif;

            $document = Document::create([
                'etablissement_id'   => $etablissementId,
                'type_document_id'   => $typeDoc->id,
                'modele_document_id' => $modele?->id,
                'numero'             => $numero,
                'statut'             => 'brouillon',
                'uid_verification'   => $uid,
                'signature_hmac'     => $hmac,
                'created_by'         => auth()->id(),
            ]);

            AttestationEmploi::create([
                'document_id'   => $document->id,
                'enseignant_id' => $enseignant->id,
                'periode_debut' => $validated['periode_debut'] ?? null,
                'periode_fin'   => $validated['periode_fin'] ?? null,
                'fonction'      => $validated['fonction'] ?? ($enseignant->specialite ?? 'Enseignant'),
                'discipline'    => $validated['discipline'] ?? $enseignant->specialite,
                'type_contrat'  => $validated['type_contrat'] ?? $enseignant->type_contrat,
            ]);

            DocumentHistorique::create([
                'document_id' => $document->id,
                'action'      => 'creation',
                'user_id'     => auth()->id(),
                'ip'          => request()->ip(),
            ]);

            if (!empty($validated['valider_direct'])) {
                $this->workflow->submit($document);
                $this->workflow->validate($document);
            }
        });

        return back()->with('success', 'Attestation d\'emploi générée.');
    }

    public function validate(Document $document): RedirectResponse
    {
        $this->authorize('documents.validate');
        $this->checkEtab($document);

        if ($document->statut === 'brouillon') {
            $this->workflow->submit($document);
        }
        $this->workflow->validate($document);

        return back()->with('success', 'Attestation validée.');
    }

    public function cancel(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('documents.cancel');
        $this->checkEtab($document);

        $request->validate(['motif' => 'required|string|max:500']);
        $this->workflow->cancel($document, $request->motif);

        return back()->with('success', 'Attestation annulée.');
    }

    public function pdf(Document $document): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('documents.print');
        $this->checkEtab($document);

        $document->loadMissing([
            'attestationEmploi.enseignant.user',
            'typeDocument', 'modeleDocument',
        ]);

        return $this->exporter->download($document);
    }

    private function checkEtab(Document $document): void
    {
        abort_if($document->etablissement_id !== auth()->user()->etablissement_id, 403);
    }
}
