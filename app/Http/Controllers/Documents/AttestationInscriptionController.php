<?php

namespace App\Http\Controllers\Documents;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Documents\Models\AttestationInscription;
use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Models\DocumentHistorique;
use App\Domains\Documents\Models\TypeDocument;
use App\Domains\Documents\Services\DocumentNumberingService;
use App\Domains\Documents\Services\DocumentSecurityService;
use App\Domains\Documents\Services\DocumentWorkflowService;
use App\Domains\Documents\Services\PdfDocumentExporter;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttestationInscriptionController extends Controller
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

        $query = AttestationInscription::with([
                'document:id,numero,statut,created_at,date_validation,created_by',
                'document.createdBy:id,prenom,nom',
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
                'anneeScolaire:id,code',
            ])
            ->whereHas('document', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($anneeId = $request->get('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $anneeId);
        }
        if ($statut = $request->get('statut')) {
            $query->whereHas('document', fn($q) => $q->where('statut', $statut));
        }

        $attestations = $query->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')->get(['id', 'libelle'])
            : collect();

        // Élèves inscrits dans l'année active (pour le formulaire)
        $elevesInscrits = $anneeActive
            ? Inscription::where('annee_scolaire_id', $anneeActive->id)
                ->where('statut', 'active')
                ->whereHas('classe', fn($q) => $q->where('etablissement_id', $etablissementId))
                ->with(['eleve:id,nom,prenom,matricule', 'classe:id,libelle'])
                ->get()
                ->map(fn($i) => [
                    'eleve_id'  => $i->eleve_id,
                    'classe_id' => $i->classe_id,
                    'prenom'    => $i->eleve?->prenom,
                    'nom'       => $i->eleve?->nom,
                    'matricule' => $i->eleve?->matricule,
                    'classe'    => $i->classe?->libelle,
                    'date_inscription' => $i->created_at?->toDateString(),
                ])
            : collect();

        return Inertia::render('Documents/Attestations/InscriptionIndex', [
            'attestations'  => $attestations,
            'classes'       => $classes,
            'elevesInscrits'=> $elevesInscrits,
            'anneeActive'   => $anneeActive,
            'filters'       => $request->only('classe_id', 'annee_scolaire_id', 'statut'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('attestations.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'eleve_id'         => 'required|exists:eleves,id',
            'classe_id'        => 'required|exists:classes,id',
            'observation'      => 'nullable|string|max:500',
            'valider_direct'   => 'boolean',
        ]);

        Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')->first();

        $typeDoc = TypeDocument::where('etablissement_id', $etablissementId)
            ->where('code', 'AI')->firstOrFail();

        $inscription = Inscription::where('eleve_id', $validated['eleve_id'])
            ->where('classe_id', $validated['classe_id'])
            ->where('statut', 'active')
            ->first();

        DB::transaction(function () use ($validated, $etablissementId, $anneeActive, $typeDoc, $inscription) {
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

            AttestationInscription::create([
                'document_id'       => $document->id,
                'eleve_id'          => $validated['eleve_id'],
                'classe_id'         => $validated['classe_id'],
                'annee_scolaire_id' => $anneeActive?->id,
                'date_inscription'  => $inscription?->created_at?->toDateString(),
                'observation'       => $validated['observation'] ?? null,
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

        return back()->with('success', 'Attestation générée.');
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
            'attestationInscription.eleve', 'attestationInscription.classe',
            'attestationInscription.anneeScolaire',
            'typeDocument', 'modeleDocument',
        ]);

        return $this->exporter->download($document);
    }

    private function checkEtab(Document $document): void
    {
        abort_if($document->etablissement_id !== auth()->user()->etablissement_id, 403);
    }
}
