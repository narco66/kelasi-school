<?php

namespace App\Http\Controllers\Documents;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Documents\Models\BilletMouvement;
use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Models\DocumentHistorique;
use App\Domains\Documents\Models\TypeDocument;
use App\Domains\Documents\Services\DocumentNumberingService;
use App\Domains\Documents\Services\DocumentSecurityService;
use App\Domains\Documents\Services\DocumentWorkflowService;
use App\Domains\Documents\Services\PdfDocumentExporter;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BilletController extends Controller
{
    public function __construct(
        private readonly DocumentNumberingService $numbering,
        private readonly DocumentSecurityService  $security,
        private readonly DocumentWorkflowService  $workflow,
        private readonly PdfDocumentExporter      $exporter,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('billets.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')->first();

        $query = BilletMouvement::with([
                'document:id,numero,statut,created_at,type_document_id',
                'document.typeDocument:id,code,libelle,couleur',
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
            ])
            ->whereHas('document', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($type = $request->get('type_mouvement')) {
            $query->where('type_mouvement', $type);
        }
        if ($statut = $request->get('statut')) {
            $query->whereHas('document', fn($q) => $q->where('statut', $statut));
        }
        if ($date = $request->get('date')) {
            $query->whereDate('date_heure_depart', $date);
        }

        $billets = $query->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')->get(['id', 'libelle'])
            : collect();

        return Inertia::render('Documents/Billets/Index', [
            'billets'     => $billets,
            'classes'     => $classes,
            'anneeActive' => $anneeActive,
            'filters'     => $request->only('classe_id', 'type_mouvement', 'statut', 'date'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('billets.manage');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'eleve_id'          => 'required|exists:eleves,id',
            'classe_id'         => 'required|exists:classes,id',
            'type_mouvement'    => 'required|in:sortie,entree,retard',
            'date_heure_depart' => 'nullable|date',
            'date_heure_retour' => 'nullable|date|after_or_equal:date_heure_depart',
            'motif'             => 'required|string|max:500',
            'autorise_par'      => 'nullable|string|max:200',
            'accompagnant'      => 'nullable|string|max:200',
            'valider_direct'    => 'boolean',
        ]);

        Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')->first();

        $typeDoc = TypeDocument::where('etablissement_id', $etablissementId)
            ->where('code', 'BS')->firstOrFail();

        $modele = $typeDoc->modeleActif;

        DB::transaction(function () use ($validated, $etablissementId, $anneeActive, $typeDoc, $modele) {
            $uid    = $this->security->generateUid();
            $numero = $this->numbering->next($typeDoc, $etablissementId, $anneeActive?->id);
            $hmac   = $this->security->generateHmac($uid, $numero, $typeDoc->code);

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

            BilletMouvement::create([
                'document_id'       => $document->id,
                'eleve_id'          => $validated['eleve_id'],
                'classe_id'         => $validated['classe_id'],
                'annee_scolaire_id' => $anneeActive?->id,
                'type_mouvement'    => $validated['type_mouvement'],
                'date_heure_depart' => $validated['date_heure_depart'] ?? now(),
                'date_heure_retour' => $validated['date_heure_retour'] ?? null,
                'motif'             => $validated['motif'],
                'autorise_par'      => $validated['autorise_par'] ?? null,
                'accompagnant'      => $validated['accompagnant'] ?? null,
            ]);

            DocumentHistorique::create([
                'document_id' => $document->id,
                'action'      => 'creation',
                'user_id'     => auth()->id(),
                'ip'          => request()->ip(),
            ]);

            // Validation directe possible (CPE crée + valide en une action)
            if (!empty($validated['valider_direct'])) {
                $this->workflow->submit($document);
                $this->workflow->validate($document);
            }
        });

        return back()->with('success', 'Billet créé.');
    }

    public function validate(Document $document): RedirectResponse
    {
        $this->authorize('billets.manage');
        $this->checkEtab($document);

        if ($document->statut === 'brouillon') {
            $this->workflow->submit($document);
        }
        $this->workflow->validate($document);

        return back()->with('success', 'Billet validé.');
    }

    public function cancel(Request $request, Document $document): RedirectResponse
    {
        $this->authorize('billets.manage');
        $this->checkEtab($document);

        $request->validate(['motif' => 'required|string|max:500']);
        $this->workflow->cancel($document, $request->motif);

        return back()->with('success', 'Billet annulé.');
    }

    public function pdf(Document $document): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('documents.print');
        $this->checkEtab($document);

        $document->loadMissing(['billetMouvement.eleve', 'billetMouvement.classe', 'typeDocument', 'modeleDocument']);

        return $this->exporter->download($document);
    }

    public function elevesParClasse(Request $request): \Illuminate\Http\JsonResponse
    {
        $etablissementId = auth()->user()->etablissement_id;

        Classe::where('id', $request->get('classe_id'))
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $eleves = Inscription::where('classe_id', $request->get('classe_id'))
            ->where('statut', 'active')
            ->with('eleve:id,nom,prenom,matricule')
            ->orderBy('numero_ordre')
            ->get()
            ->map(fn($i) => $i->eleve);

        return response()->json($eleves);
    }

    private function checkEtab(Document $document): void
    {
        abort_if($document->etablissement_id !== auth()->user()->etablissement_id, 403);
    }
}
