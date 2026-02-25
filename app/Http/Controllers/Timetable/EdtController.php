<?php

namespace App\Http\Controllers\Timetable;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Core\Models\Salle;
use App\Domains\Timetable\Models\CreneauHoraire;
use App\Domains\Timetable\Models\Seance;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EdtController extends Controller
{
    // ─── Main page ────────────────────────────────────────────────────────────

    public function index(Request $request): Response
    {
        $this->authorize('edt.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        $creneaux = $anneeActive
            ? CreneauHoraire::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('jour_semaine')
                ->orderBy('heure_debut')
                ->get()
            : collect();

        $salles = Salle::where('etablissement_id', $etablissementId)
            ->where('disponible', true)
            ->orderBy('libelle')
            ->get(['id', 'libelle', 'code', 'capacite']);

        $selectedClasseId = (int) $request->get('classe_id') ?: null;
        $seances          = collect();
        $affectations     = collect();
        $hasDraft         = false;
        $hasPublished     = false;

        if ($selectedClasseId && $anneeActive) {
            $brouillons = Seance::where('classe_id', $selectedClasseId)
                ->where('statut', 'brouillon')
                ->count();

            $hasDraft     = $brouillons > 0;
            $hasPublished = Seance::where('classe_id', $selectedClasseId)
                ->where('statut', 'publie')
                ->exists();

            // Show brouillon if exists, else publie
            $statutFilter = $hasDraft ? 'brouillon' : 'publie';

            $seances = Seance::where('classe_id', $selectedClasseId)
                ->where('statut', $statutFilter)
                ->with([
                    'matiere:id,libelle,couleur',
                    'enseignant:id,nom,prenom',
                    'salle:id,libelle,code',
                    'creneau',
                ])
                ->get();

            $affectations = AffectationEnseignant::where('classe_id', $selectedClasseId)
                ->where('annee_scolaire_id', $anneeActive->id)
                ->with([
                    'matiere:id,libelle,couleur',
                    'user:id,nom,prenom',
                ])
                ->get();
        }

        return Inertia::render('Timetable/Index', [
            'classes'          => $classes,
            'creneaux'         => $creneaux,
            'salles'           => $salles,
            'seances'          => $seances,
            'affectations'     => $affectations,
            'anneeActive'      => $anneeActive,
            'selectedClasseId' => $selectedClasseId,
            'hasDraft'         => $hasDraft,
            'hasPublished'     => $hasPublished,
            'filters'          => $request->only('classe_id'),
            'canEdit'          => auth()->user()->can('edt.edit') || auth()->user()->can('edt.create'),
            'canPublish'       => auth()->user()->can('edt.publier'),
        ]);
    }

    // ─── Seance CRUD (JSON) ───────────────────────────────────────────────────

    public function storeSeance(Request $request): JsonResponse
    {
        $this->authorize('edt.create');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'          => 'required|exists:classes,id',
            'matiere_id'         => 'required|exists:matieres,id',
            'user_enseignant_id' => 'required|exists:users,id',
            'salle_id'           => 'nullable|exists:salles,id',
            'creneau_id'         => 'required|exists:creneaux_horaires,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        // Check class already occupies this slot
        $slotTaken = Seance::where('classe_id', $classe->id)
            ->where('creneau_id', $validated['creneau_id'])
            ->whereIn('statut', ['brouillon', 'publie'])
            ->first();

        if ($slotTaken) {
            return response()->json([
                'conflicts' => [[
                    'type'    => 'classe',
                    'message' => "Ce créneau est déjà occupé par {$slotTaken->matiere->libelle}",
                ]],
            ], 422);
        }

        $conflicts = $this->detectConflicts(
            $validated['creneau_id'],
            $validated['classe_id'],
            $validated['user_enseignant_id'],
            $validated['salle_id'] ?? null,
        );

        if (! empty($conflicts)) {
            return response()->json(['conflicts' => $conflicts], 422);
        }

        $version = $this->currentDraftVersion($classe->id);

        $seance = Seance::create(array_merge($validated, [
            'statut'           => 'brouillon',
            'version'          => $version,
            'user_createur_id' => auth()->id(),
        ]));

        $seance->load([
            'matiere:id,libelle,couleur',
            'enseignant:id,nom,prenom',
            'salle:id,libelle,code',
            'creneau',
        ]);

        return response()->json(['seance' => $seance], 201);
    }

    public function updateSeance(Request $request, Seance $seance): JsonResponse
    {
        $this->authorize('edt.edit');
        $this->abortIfForeignEtablissement($seance);

        abort_if($seance->statut === 'publie', 422, 'Impossible de modifier une séance publiée. Créez un brouillon.');

        $validated = $request->validate([
            'creneau_id' => 'sometimes|exists:creneaux_horaires,id',
            'salle_id'   => 'nullable|exists:salles,id',
        ]);

        $newCreneauId = $validated['creneau_id'] ?? $seance->creneau_id;
        $newSalleId   = array_key_exists('salle_id', $validated)
            ? $validated['salle_id']
            : $seance->salle_id;

        if ($newCreneauId !== $seance->creneau_id) {
            // Check new slot not taken by the same class
            $slotTaken = Seance::where('classe_id', $seance->classe_id)
                ->where('creneau_id', $newCreneauId)
                ->whereIn('statut', ['brouillon', 'publie'])
                ->where('id', '!=', $seance->id)
                ->first();

            if ($slotTaken) {
                return response()->json([
                    'conflicts' => [[
                        'type'    => 'classe',
                        'message' => "Ce créneau est déjà occupé par {$slotTaken->matiere->libelle}",
                    ]],
                ], 422);
            }

            $conflicts = $this->detectConflicts(
                $newCreneauId,
                $seance->classe_id,
                $seance->user_enseignant_id,
                $newSalleId,
                $seance->id,
            );

            if (! empty($conflicts)) {
                return response()->json(['conflicts' => $conflicts], 422);
            }
        }

        $seance->update(array_filter([
            'creneau_id' => $newCreneauId,
            'salle_id'   => $newSalleId,
        ], fn($v) => $v !== null || array_key_exists('salle_id', $validated)));

        $seance->load([
            'matiere:id,libelle,couleur',
            'enseignant:id,nom,prenom',
            'salle:id,libelle,code',
            'creneau',
        ]);

        return response()->json(['seance' => $seance]);
    }

    public function destroySeance(Seance $seance): JsonResponse
    {
        $this->authorize('edt.edit');
        $this->abortIfForeignEtablissement($seance);
        abort_if($seance->statut === 'publie', 422, 'Impossible de supprimer une séance publiée. Créez un brouillon.');

        $seance->delete();

        return response()->json(['deleted' => true]);
    }

    // ─── Workflow ─────────────────────────────────────────────────────────────

    public function publish(Request $request): RedirectResponse
    {
        $this->authorize('edt.publier');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $draftCount = Seance::where('classe_id', $classe->id)
            ->where('statut', 'brouillon')
            ->count();

        abort_if($draftCount === 0, 422, 'Aucun brouillon à publier pour cette classe.');

        $version = Seance::where('classe_id', $classe->id)
            ->where('statut', 'brouillon')
            ->max('version');

        // Archive existing published seances
        Seance::where('classe_id', $classe->id)
            ->where('statut', 'publie')
            ->update(['statut' => 'annule']);

        // Publish the draft
        Seance::where('classe_id', $classe->id)
            ->where('statut', 'brouillon')
            ->update([
                'statut'             => 'publie',
                'user_validateur_id' => auth()->id(),
            ]);

        return redirect()->route('edt.index', ['classe_id' => $classe->id])
            ->with('success', "EDT publié — Version {$version} · {$draftCount} séance(s).");
    }

    public function revert(Request $request): RedirectResponse
    {
        $this->authorize('edt.edit');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $deleted = Seance::where('classe_id', $classe->id)
            ->where('statut', 'brouillon')
            ->delete();

        return redirect()->route('edt.index', ['classe_id' => $classe->id])
            ->with('success', "{$deleted} séance(s) de brouillon supprimées.");
    }

    public function duplicate(Request $request): JsonResponse
    {
        $this->authorize('edt.create');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        // Only duplicate if no draft exists
        $hasDraft = Seance::where('classe_id', $classe->id)
            ->where('statut', 'brouillon')
            ->exists();

        if ($hasDraft) {
            return response()->json(['message' => 'Un brouillon existe déjà pour cette classe.'], 422);
        }

        $published = Seance::where('classe_id', $classe->id)
            ->where('statut', 'publie')
            ->get();

        if ($published->isEmpty()) {
            return response()->json(['message' => 'Aucune séance publiée à dupliquer.'], 422);
        }

        $version = ($published->max('version') ?? 0) + 1;

        $newSeances = $published->map(fn($s) => Seance::create([
            'classe_id'          => $s->classe_id,
            'matiere_id'         => $s->matiere_id,
            'user_enseignant_id' => $s->user_enseignant_id,
            'salle_id'           => $s->salle_id,
            'creneau_id'         => $s->creneau_id,
            'statut'             => 'brouillon',
            'version'            => $version,
            'user_createur_id'   => auth()->id(),
        ]))->each(fn($s) => $s->load([
            'matiere:id,libelle,couleur',
            'enseignant:id,nom,prenom',
            'salle:id,libelle,code',
            'creneau',
        ]));

        return response()->json(['seances' => $newSeances]);
    }

    // ─── PDF Export ───────────────────────────────────────────────────────────

    public function pdf(Request $request): mixed
    {
        $this->authorize('edt.view');

        $etablissementId = auth()->user()->etablissement_id;

        $classeId = $request->get('classe_id');
        $anneeId  = $request->get('annee_scolaire_id');
        $statut   = $request->get('statut', 'publie');

        $classe = Classe::where('id', $classeId)
            ->where('etablissement_id', $etablissementId)
            ->with('niveau')
            ->firstOrFail();

        // Fall back to the active year if not explicitly provided
        $anneeActive = $anneeId
            ? AnneeScolaire::find($anneeId)
            : AnneeScolaire::where('etablissement_id', $etablissementId)
                ->where('statut', 'active')
                ->first();

        $anneeId = $anneeActive?->id;

        $creneaux = CreneauHoraire::where('annee_scolaire_id', $anneeId)
            ->where('etablissement_id', $etablissementId)
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->get();

        $seancesByCreneauId = Seance::where('classe_id', $classeId)
            ->where('statut', $statut)
            ->with([
                'matiere:id,libelle,couleur',
                'enseignant:id,nom,prenom',
                'salle:id,libelle,code',
            ])
            ->get()
            ->keyBy('creneau_id');

        $etablissement = Etablissement::find($etablissementId);

        // Unique time slots (sorted)
        $timeSlots = $creneaux
            ->unique(fn($c) => $c->heure_debut . '|' . $c->heure_fin)
            ->sortBy('heure_debut')
            ->values();

        // Days present
        $dayNums  = $creneaux->pluck('jour_semaine')->unique()->sort()->values();
        $dayNames = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];

        // Build grid map: [heureDebut|heureFin][jour] → creneau_id
        $creneauGrid = [];
        foreach ($creneaux as $c) {
            $key = $c->heure_debut . '|' . $c->heure_fin;
            $creneauGrid[$key][$c->jour_semaine] = $c->id;
        }

        $pdf = Pdf::loadView('pdf.edt', [
            'classe'             => $classe,
            'anneeActive'        => $anneeActive,
            'etablissement'      => $etablissement,
            'seancesByCreneauId' => $seancesByCreneauId,
            'timeSlots'          => $timeSlots,
            'dayNums'            => $dayNums,
            'dayNames'           => $dayNames,
            'creneauGrid'        => $creneauGrid,
            'statut'             => $statut,
        ])
        ->setPaper('a4', 'landscape')
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true);

        $filename = 'edt_' . str_replace(' ', '_', $classe->libelle) . '.pdf';

        return $pdf->download($filename);
    }

    // ─── Free slots JSON ──────────────────────────────────────────────────────

    public function creneauxLibres(Request $request): JsonResponse
    {
        $etablissementId = auth()->user()->etablissement_id;

        $request->validate([
            'classe_id'         => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
        ]);

        $classeId = $request->get('classe_id');
        $anneeId  = $request->get('annee_scolaire_id');

        $creneaux = CreneauHoraire::where('annee_scolaire_id', $anneeId)
            ->where('etablissement_id', $etablissementId)
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->get();

        $occupiedIds = Seance::where('classe_id', $classeId)
            ->whereIn('statut', ['brouillon', 'publie'])
            ->pluck('creneau_id')
            ->toArray();

        $libres = $creneaux->filter(fn($c) => ! in_array($c->id, $occupiedIds))->values();

        return response()->json(['creneaux' => $libres]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function detectConflicts(
        int $creneauId,
        int $classeId,
        int $enseignantUserId,
        ?int $salleId,
        ?int $excludeId = null,
    ): array {
        $conflicts = [];

        $base = Seance::where('creneau_id', $creneauId)
            ->whereIn('statut', ['brouillon', 'publie']);

        if ($excludeId) {
            $base->where('id', '!=', $excludeId);
        }

        // Teacher conflict (same teacher, different class)
        $teacherConflict = (clone $base)
            ->where('user_enseignant_id', $enseignantUserId)
            ->where('classe_id', '!=', $classeId)
            ->with('classe:id,libelle', 'matiere:id,libelle')
            ->first();

        if ($teacherConflict) {
            $conflicts[] = [
                'type'    => 'enseignant',
                'message' => "L'enseignant est déjà assigné à {$teacherConflict->classe->libelle} ({$teacherConflict->matiere->libelle}) sur ce créneau.",
            ];
        }

        // Room conflict (same room, different class)
        if ($salleId) {
            $roomConflict = (clone $base)
                ->where('salle_id', $salleId)
                ->where('classe_id', '!=', $classeId)
                ->with('classe:id,libelle')
                ->first();

            if ($roomConflict) {
                $conflicts[] = [
                    'type'    => 'salle',
                    'message' => "La salle est déjà occupée par {$roomConflict->classe->libelle} sur ce créneau.",
                ];
            }
        }

        return $conflicts;
    }

    private function currentDraftVersion(int $classeId): int
    {
        $existingDraft = Seance::where('classe_id', $classeId)
            ->where('statut', 'brouillon')
            ->max('version');

        if ($existingDraft) {
            return $existingDraft;
        }

        $maxPublished = Seance::where('classe_id', $classeId)
            ->where('statut', 'publie')
            ->max('version') ?? 0;

        return $maxPublished + 1;
    }

    private function abortIfForeignEtablissement(Seance $seance): void
    {
        $etablissementId = auth()->user()->etablissement_id;
        $seance->loadMissing('classe');
        abort_if($seance->classe->etablissement_id !== $etablissementId, 403);
    }
}
