<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Documents\Models\Document;
use App\Domains\Finance\Models\Facture;
use App\Domains\Portal\Services\StudentScopeService;
use App\Domains\Timetable\Models\Seance;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PortailEleveController extends Controller
{
    public function __construct(
        private readonly StudentScopeService $scope,
    ) {}

    public function index(): Response
    {
        $user  = auth()->user();
        $eleve = $user->eleve()->with([
            'inscriptions' => fn ($q) => $q->where('statut', 'active')
                ->with(['classe', 'anneeScolaire']),
        ])->first();

        $inscriptionActive = null;
        $bulletins         = [];
        $factures          = [];
        $absences          = [];

        if ($eleve) {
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
                ->where('date_absence', '>=', now()->subDays(30))
                ->orderByDesc('date_absence')
                ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);
        }

        return Inertia::render('Portail/Eleve/Index', [
            'eleve' => $eleve ? [
                'id'         => $eleve->id,
                'nom'        => $eleve->nom,
                'prenom'     => $eleve->prenom,
                'matricule'  => $eleve->matricule,
                'photo_path' => $eleve->photo_path,
            ] : null,
            'inscription' => $inscriptionActive ? [
                'id'     => $inscriptionActive->id,
                'classe' => $inscriptionActive->classe,
                'annee'  => $inscriptionActive->anneeScolaire,
            ] : null,
            'bulletins' => $bulletins,
            'factures'  => $factures,
            'absences'  => $absences,
        ]);
    }

    public function notes(): Response
    {
        $user  = auth()->user();
        $eleve = $this->scope->getEleve($user);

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

        return Inertia::render('Portail/Eleve/Notes', [
            'eleve'       => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'inscription' => $inscriptionActive,
            'periodes'    => $periodes,
        ]);
    }

    public function edt(): Response
    {
        $user  = auth()->user();
        $eleve = $this->scope->getEleve($user);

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
                    'enseignant' => $s->enseignant ? [
                        'nom'    => $s->enseignant->nom,
                        'prenom' => $s->enseignant->prenom,
                    ] : null,
                    'salle'    => $s->salle?->libelle,
                    'creneau'  => $s->creneau ? [
                        'id'          => $s->creneau->id,
                        'jour'        => $s->creneau->jour_semaine,
                        'heure_debut' => $s->creneau->heure_debut,
                        'heure_fin'   => $s->creneau->heure_fin,
                    ] : null,
                ])
                ->values();
        }

        return Inertia::render('Portail/Eleve/Edt', [
            'eleve'       => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'inscription' => $inscriptionActive,
            'seances'     => $seances,
        ]);
    }

    public function absences(): Response
    {
        $user  = auth()->user();
        $eleve = $this->scope->getEleve($user);

        $absences = $eleve->absences()
            ->orderByDesc('date_absence')
            ->get(['id', 'date_absence', 'type', 'justifiee', 'motif']);

        $stats = [
            'total'        => $absences->count(),
            'justifiees'   => $absences->where('justifiee', true)->count(),
            'injustifiees' => $absences->where('justifiee', false)->count(),
        ];

        return Inertia::render('Portail/Eleve/Absences', [
            'eleve'    => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'absences' => $absences,
            'stats'    => $stats,
        ]);
    }

    public function documents(): Response
    {
        $user  = auth()->user();
        $eleve = $this->scope->getEleve($user);

        $documents = Document::where(function ($q) use ($eleve) {
                $q->whereHas('billetMouvement', fn ($q2) => $q2->where('eleve_id', $eleve->id))
                    ->orWhereHas('attestationInscription', fn ($q2) => $q2->where('eleve_id', $eleve->id))
                    ->orWhereHas('cibles', fn ($q2) => $q2->where('cible_type', 'eleve')->where('eleve_id', $eleve->id));
            })
            ->whereIn('statut', ['valide', 'imprime'])
            ->with('typeDocument')
            ->orderByDesc('created_at')
            ->get(['id', 'numero', 'statut', 'created_at', 'type_document_id']);

        return Inertia::render('Portail/Eleve/Documents', [
            'eleve'     => ['id' => $eleve->id, 'nom' => $eleve->nom, 'prenom' => $eleve->prenom],
            'documents' => $documents,
        ]);
    }
}
