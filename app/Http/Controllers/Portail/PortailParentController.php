<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Documents\Models\Document;
use App\Domains\Finance\Models\Facture;
use App\Domains\People\Models\Eleve;
use App\Domains\Portal\Services\ParentScopeService;
use App\Domains\Timetable\Models\Seance;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortailParentController extends Controller
{
    public function __construct(
        private readonly ParentScopeService $scope,
    ) {}

    public function index(): Response
    {
        $user   = auth()->user();
        $parent = $user->parentEleve()->with([
            'eleves' => fn ($q) => $q->wherePivot('peut_consulter', true)
                ->with(['inscriptions' => fn ($q2) => $q2->where('statut', 'active')->with(['classe', 'anneeScolaire'])]),
        ])->first();

        $enfants = [];

        if ($parent) {
            foreach ($parent->eleves as $eleve) {
                $inscriptionActive = $eleve->inscriptions->first();

                $bulletins = $eleve->bulletins()
                    ->whereIn('statut', ['valide', 'verrouille'])
                    ->with('periode')
                    ->orderByDesc('created_at')
                    ->get(['id', 'eleve_id', 'periode_id', 'statut', 'created_at']);

                $factures = Facture::where('eleve_id', $eleve->id)
                    ->where('statut', '!=', 'annulee')
                    ->orderByDesc('date_emission')
                    ->get(['id', 'reference', 'montant_total', 'montant_du', 'montant_paye', 'statut', 'date_emission', 'date_echeance']);

                $absences = $eleve->absences()
                    ->where('date_absence', '>=', now()->startOfMonth())
                    ->orderByDesc('date_absence')
                    ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);

                $enfants[] = [
                    'id'          => $eleve->id,
                    'nom'         => $eleve->nom,
                    'prenom'      => $eleve->prenom,
                    'matricule'   => $eleve->matricule,
                    'photo_path'  => $eleve->photo_path,
                    'lien'        => $eleve->pivot->lien ?? null,
                    'inscription' => $inscriptionActive ? [
                        'id'     => $inscriptionActive->id,
                        'classe' => $inscriptionActive->classe,
                        'annee'  => $inscriptionActive->anneeScolaire,
                    ] : null,
                    'bulletins'   => $bulletins,
                    'factures'    => $factures,
                    'absences'    => $absences,
                ];
            }
        }

        return Inertia::render('Portail/Parent/Index', [
            'parent'  => $parent ? [
                'id'     => $parent->id,
                'nom'    => $parent->nom,
                'prenom' => $parent->prenom,
                'email'  => $parent->email,
            ] : null,
            'enfants' => $enfants,
        ]);
    }

    public function notes(Eleve $eleve): Response
    {
        $user = auth()->user();
        $this->scope->assertCanViewEleve($user, $eleve);

        $inscriptionActive = $eleve->inscriptions()
            ->where('statut', 'active')
            ->with(['classe', 'anneeScolaire'])
            ->first();

        $notesRaw = $eleve->notes()
            ->with(['evaluation' => fn ($q) => $q->with(['matiere', 'periode', 'typeEvaluation'])])
            ->get();

        $periodes = $notesRaw
            ->groupBy(fn ($n) => $n->evaluation?->periode_id ?? 0)
            ->map(function ($groupNotes) {
                $first = $groupNotes->first();
                return [
                    'id'      => $first?->evaluation?->periode_id,
                    'libelle' => $first?->evaluation?->periode?->libelle ?? 'Période inconnue',
                    'notes'   => $groupNotes->map(fn ($n) => [
                        'id'           => $n->id,
                        'valeur'       => $n->valeur,
                        'code_absence' => $n->code_absence,
                        'appreciation' => $n->appreciation,
                        'evaluation'   => [
                            'id'        => $n->evaluation->id,
                            'libelle'   => $n->evaluation->libelle,
                            'bareme'    => $n->evaluation->bareme,
                            'date_eval' => $n->evaluation->date_eval,
                            'matiere'   => $n->evaluation->matiere?->only(['id', 'libelle', 'code']),
                            'type'      => $n->evaluation->typeEvaluation?->libelle,
                        ],
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('Portail/Parent/EnfantNotes', [
            'eleve'       => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom, 'matricule' => $eleve->matricule],
            'inscription' => $inscriptionActive,
            'periodes'    => $periodes,
        ]);
    }

    public function edt(Eleve $eleve): Response
    {
        $user = auth()->user();
        $this->scope->assertCanViewEleve($user, $eleve);

        $inscriptionActive = $eleve->inscriptions()
            ->where('statut', 'active')
            ->with(['classe', 'anneeScolaire'])
            ->first();

        $seances = [];
        if ($inscriptionActive) {
            $seances = Seance::where('classe_id', $inscriptionActive->classe_id)
                ->where('statut', 'publie')
                ->with(['creneau', 'matiere', 'enseignant', 'salle'])
                ->get()
                ->map(fn ($s) => [
                    'id'         => $s->id,
                    'matiere'    => $s->matiere?->only(['id', 'libelle', 'code']),
                    'enseignant' => $s->enseignant ? ['nom' => $s->enseignant->nom, 'prenom' => $s->enseignant->prenom] : null,
                    'salle'      => $s->salle?->libelle,
                    'creneau'    => $s->creneau ? [
                        'id'          => $s->creneau->id,
                        'jour'        => $s->creneau->jour_semaine,
                        'heure_debut' => $s->creneau->heure_debut,
                        'heure_fin'   => $s->creneau->heure_fin,
                    ] : null,
                ])
                ->values();
        }

        return Inertia::render('Portail/Parent/EnfantEdt', [
            'eleve'       => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'inscription' => $inscriptionActive,
            'seances'     => $seances,
        ]);
    }

    public function absences(Eleve $eleve): Response
    {
        $user = auth()->user();
        $this->scope->assertCanViewEleve($user, $eleve);

        $absences = $eleve->absences()
            ->orderByDesc('date_absence')
            ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);

        $stats = [
            'total'        => $absences->count(),
            'justifiees'   => $absences->where('justifiee', true)->count(),
            'injustifiees' => $absences->where('justifiee', false)->count(),
        ];

        return Inertia::render('Portail/Parent/EnfantAbsences', [
            'eleve'    => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'absences' => $absences,
            'stats'    => $stats,
        ]);
    }

    public function documents(Eleve $eleve): Response
    {
        $user = auth()->user();
        $this->scope->assertCanViewEleve($user, $eleve);

        $documents = Document::where(function ($q) use ($eleve) {
                $q->whereHas('billetMouvement', fn ($q2) => $q2->where('eleve_id', $eleve->id))
                    ->orWhereHas('attestationInscription', fn ($q2) => $q2->where('eleve_id', $eleve->id))
                    ->orWhereHas('cibles', fn ($q2) => $q2->where('cible_type', 'eleve')->where('eleve_id', $eleve->id));
            })
            ->whereIn('statut', ['valide', 'imprime'])
            ->with('typeDocument')
            ->orderByDesc('created_at')
            ->get(['id', 'numero', 'statut', 'created_at', 'type_document_id']);

        return Inertia::render('Portail/Parent/EnfantDocuments', [
            'eleve'     => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'documents' => $documents,
        ]);
    }
}
