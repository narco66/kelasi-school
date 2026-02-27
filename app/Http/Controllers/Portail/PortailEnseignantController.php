<?php

namespace App\Http\Controllers\Portail;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\NoteAuditLog;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\Inscription;
use App\Domains\Portal\Services\TeacherScopeService;
use App\Domains\Timetable\Models\Seance;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortailEnseignantController extends Controller
{
    public function __construct(
        private readonly TeacherScopeService $scope,
    ) {}

    public function index(): Response
    {
        $user            = auth()->user();
        $enseignant      = $user->enseignant;
        $etablissementId = $user->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $affectations       = [];
        $evaluationsPending = [];
        $stats              = ['nb_classes' => 0, 'nb_eleves' => 0];

        if ($anneeActive) {
            $affectations = AffectationEnseignant::where('user_id', $user->id)
                ->where('annee_scolaire_id', $anneeActive->id)
                ->with(['classe', 'matiere'])
                ->get();

            $classeIds = $affectations->pluck('classe_id')->unique()->values();

            $stats = [
                'nb_classes' => $classeIds->count(),
                'nb_eleves'  => Inscription::where('annee_scolaire_id', $anneeActive->id)
                    ->where('statut', 'active')
                    ->whereIn('classe_id', $classeIds)
                    ->count(),
            ];

            $evaluationsPending = Evaluation::whereIn('classe_id', $classeIds)
                ->where('user_createur_id', $user->id)
                ->whereIn('statut', ['brouillon', 'soumis'])
                ->with(['classe', 'matiere', 'periode'])
                ->orderByDesc('date_eval')
                ->limit(10)
                ->get(['id', 'libelle', 'date_eval', 'statut', 'classe_id', 'matiere_id', 'periode_id']);
        }

        return Inertia::render('Portail/Enseignant/Index', [
            'enseignant'         => $enseignant ? [
                'id'     => $enseignant->id,
                'nom'    => $enseignant->nom,
                'prenom' => $enseignant->prenom,
            ] : null,
            'anneeActive'        => $anneeActive,
            'affectations'       => $affectations,
            'evaluationsPending' => $evaluationsPending,
            'stats'              => $stats,
        ]);
    }

    public function edt(): Response
    {
        $user = auth()->user();

        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        $seances = Seance::where('user_enseignant_id', $user->id)
            ->where('statut', 'publie')
            ->with(['creneau', 'matiere', 'classe', 'salle'])
            ->get()
            ->map(fn ($s) => [
                'id'       => $s->id,
                'matiere'  => $s->matiere?->only(['id', 'libelle', 'code']),
                'classe'   => $s->classe?->only(['id', 'libelle']),
                'salle'    => $s->salle?->libelle,
                'creneau'  => $s->creneau ? [
                    'id'          => $s->creneau->id,
                    'jour'        => $s->creneau->jour_semaine,
                    'heure_debut' => $s->creneau->heure_debut,
                    'heure_fin'   => $s->creneau->heure_fin,
                ] : null,
            ])
            ->values();

        return Inertia::render('Portail/Enseignant/Edt', [
            'enseignant'  => ['nom' => $user->nom, 'prenom' => $user->prenom],
            'anneeActive' => $anneeActive,
            'seances'     => $seances,
        ]);
    }

    public function eleves(Classe $classe): Response
    {
        $user = auth()->user();
        $this->scope->assertOwnsClasse($user, $classe->id);

        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        $inscrits = Inscription::where('classe_id', $classe->id)
            ->when($anneeActive, fn ($q) => $q->where('annee_scolaire_id', $anneeActive->id))
            ->where('statut', 'active')
            ->with(['eleve'])
            ->get()
            ->map(fn ($i) => [
                'id'         => $i->eleve->id,
                'nom'        => $i->eleve->nom,
                'prenom'     => $i->eleve->prenom,
                'matricule'  => $i->eleve->matricule,
                'photo_path' => $i->eleve->photo_path,
                'absences_mois' => $i->eleve->absences()
                    ->where('date_absence', '>=', now()->startOfMonth())
                    ->count(),
            ])
            ->sortBy('nom')
            ->values();

        return Inertia::render('Portail/Enseignant/ClasseEleves', [
            'classe'  => $classe->only(['id', 'libelle']),
            'eleves'  => $inscrits,
            'annee'   => $anneeActive,
        ]);
    }

    public function saisieNotes(Evaluation $evaluation): Response
    {
        $user = auth()->user();
        $this->scope->assertOwnsEvaluation($user, $evaluation);

        $evaluation->load(['classe', 'matiere', 'periode', 'typeEvaluation']);

        $anneeActive = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
            ->where('statut', 'active')
            ->first();

        // Élèves inscrits dans la classe
        $inscrits = Inscription::where('classe_id', $evaluation->classe_id)
            ->when($anneeActive, fn ($q) => $q->where('annee_scolaire_id', $anneeActive->id))
            ->where('statut', 'active')
            ->with('eleve')
            ->get()
            ->map(fn ($i) => $i->eleve)
            ->sortBy('nom')
            ->values();

        // Notes existantes indexées par eleve_id
        $notesExistantes = Note::where('evaluation_id', $evaluation->id)
            ->get()
            ->keyBy('eleve_id');

        $lignes = $inscrits->map(fn ($eleve) => [
            'eleve_id'     => $eleve->id,
            'nom'          => $eleve->nom,
            'prenom'       => $eleve->prenom,
            'matricule'    => $eleve->matricule,
            'photo_path'   => $eleve->photo_path,
            'valeur'       => $notesExistantes->get($eleve->id)?->valeur,
            'code_absence' => $notesExistantes->get($eleve->id)?->code_absence,
            'appreciation' => $notesExistantes->get($eleve->id)?->appreciation,
        ]);

        return Inertia::render('Portail/Enseignant/SaisieNotes', [
            'evaluation' => [
                'id'       => $evaluation->id,
                'libelle'  => $evaluation->libelle,
                'bareme'   => $evaluation->bareme,
                'date_eval'=> $evaluation->date_eval,
                'statut'   => $evaluation->statut,
                'classe'   => $evaluation->classe?->only(['id', 'libelle']),
                'matiere'  => $evaluation->matiere?->only(['id', 'libelle', 'code']),
                'periode'  => $evaluation->periode?->only(['id', 'libelle']),
                'type'     => $evaluation->typeEvaluation?->libelle,
            ],
            'lignes' => $lignes,
        ]);
    }

    public function saveNotes(Request $request, Evaluation $evaluation): RedirectResponse
    {
        $user = auth()->user();
        $this->scope->assertOwnsEvaluation($user, $evaluation);

        abort_if(
            $evaluation->statut !== 'brouillon',
            422,
            'La saisie de notes n\'est possible qu\'en statut brouillon.'
        );

        $validated = $request->validate([
            'notes'                => 'required|array',
            'notes.*.eleve_id'     => 'required|exists:eleves,id',
            'notes.*.valeur'       => 'nullable|numeric|min:0|max:' . $evaluation->bareme,
            'notes.*.code_absence' => 'nullable|in:ABS,EXC,NE',
            'notes.*.appreciation' => 'nullable|string|max:500',
        ]);

        foreach ($validated['notes'] as $row) {
            $hasAbsence = !empty($row['code_absence']);
            $newValeur  = $hasAbsence ? null : ($row['valeur'] ?? null);
            $newAbsence = $hasAbsence ? $row['code_absence'] : null;

            $existing = Note::where('evaluation_id', $evaluation->id)
                ->where('eleve_id', $row['eleve_id'])
                ->first();

            $noteChanged = $existing && (
                (string) $existing->valeur !== (string) $newValeur ||
                $existing->code_absence    !== $newAbsence
            );

            $note = Note::updateOrCreate(
                ['evaluation_id' => $evaluation->id, 'eleve_id' => $row['eleve_id']],
                [
                    'valeur'       => $newValeur,
                    'code_absence' => $newAbsence,
                    'appreciation' => $row['appreciation'] ?? null,
                ]
            );

            if ($noteChanged) {
                NoteAuditLog::create([
                    'note_id'          => $note->id,
                    'user_id'          => $user->id,
                    'ancienne_valeur'  => $existing->valeur,
                    'nouvelle_valeur'  => $newValeur,
                    'ancienne_absence' => $existing->code_absence,
                    'nouvelle_absence' => $newAbsence,
                    'justification'    => 'Saisie via portail enseignant',
                    'ip'               => $request->ip(),
                ]);
            }
        }

        return back()->with('success', 'Notes enregistrées avec succès.');
    }

    public function saveAppreciation(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'bulletin_id'  => 'required|exists:bulletins,id',
            'appreciation' => 'nullable|string|max:1000',
        ]);

        $bulletin = \App\Domains\Academic\Models\Bulletin::findOrFail($validated['bulletin_id']);

        // Vérifier que la classe du bulletin appartient à l'enseignant
        $this->scope->assertOwnsClasse($user, $bulletin->classe_id);

        $bulletin->update(['appreciation_generale' => $validated['appreciation']]);

        return back()->with('success', 'Appréciation enregistrée.');
    }
}
