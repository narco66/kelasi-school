<?php

namespace App\Http\Controllers\People;

use App\Domains\Comms\Models\Notification;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\People\Models\IncidentDisciplinaire;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncidentDisciplinaireController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('incidents.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = IncidentDisciplinaire::with([
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
            ])
            ->where(function ($q) use ($etablissementId) {
                $q->whereHas('classe', fn($c) => $c->where('etablissement_id', $etablissementId))
                  ->orWhereHas('eleve', fn($e) => $e->where('etablissement_id', $etablissementId));
            });

        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($eleveId = $request->get('eleve_id')) {
            $query->where('eleve_id', $eleveId);
        }
        if ($gravite = $request->get('gravite')) {
            $query->where('gravite', $gravite);
        }
        if ($dateDebut = $request->get('date_debut')) {
            $query->where('date_incident', '>=', $dateDebut);
        }
        if ($dateFin = $request->get('date_fin')) {
            $query->where('date_incident', '<=', $dateFin);
        }

        $incidents = $query->orderByDesc('date_incident')
            ->paginate(30)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        // Stats (établissement-wide, no year filter for incidents)
        $statsBase = IncidentDisciplinaire::where(function ($q) use ($etablissementId) {
            $q->whereHas('classe', fn($c) => $c->where('etablissement_id', $etablissementId))
              ->orWhereHas('eleve', fn($e) => $e->where('etablissement_id', $etablissementId));
        });

        $stats = [
            'total'           => (clone $statsBase)->count(),
            'graves'          => (clone $statsBase)->whereIn('gravite', ['grave', 'tres_grave'])->count(),
            'parent_notifie'  => (clone $statsBase)->where('parent_notifie', true)->count(),
            'sans_mesure'     => (clone $statsBase)->whereNull('mesure')->count(),
        ];

        // Élèves for selected classe (pour le formulaire)
        $elevesClasse = [];
        if ($classeId = $request->get('classe_id')) {
            $elevesClasse = Inscription::where('classe_id', $classeId)
                ->where('statut', 'active')
                ->with('eleve:id,nom,prenom,matricule')
                ->orderBy('numero_ordre')
                ->get()
                ->map(fn($i) => $i->eleve);
        }

        return Inertia::render('People/Incidents/Index', [
            'incidents'    => $incidents,
            'classes'      => $classes,
            'anneeActive'  => $anneeActive,
            'stats'        => $stats,
            'filters'      => $request->only('classe_id', 'eleve_id', 'gravite', 'date_debut', 'date_fin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('incidents.saisir');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'eleve_id'       => 'required|exists:eleves,id',
            'classe_id'      => 'nullable|exists:classes,id',
            'date_incident'  => 'required|date',
            'description'    => 'required|string|max:1000',
            'gravite'        => 'required|in:faible,moyen,grave,tres_grave',
            'mesure'         => 'nullable|string|max:200',
            'parent_notifie' => 'boolean',
        ]);

        // Vérifier que la classe appartient à l'établissement si fournie
        if (!empty($validated['classe_id'])) {
            Classe::where('id', $validated['classe_id'])
                ->where('etablissement_id', $etablissementId)
                ->firstOrFail();
        }

        $validated['user_saisie_id'] = auth()->id();

        $incident = IncidentDisciplinaire::create($validated);

        // Notifier le parent si demandé
        if (!empty($validated['parent_notifie'])) {
            $this->notifyParent($incident);
        }

        return back()->with('success', 'Incident enregistré.');
    }

    public function update(Request $request, IncidentDisciplinaire $incident): RedirectResponse
    {
        $this->authorize('incidents.saisir');

        $this->checkEtablissement($incident);

        $validated = $request->validate([
            'mesure'         => 'nullable|string|max:200',
            'parent_notifie' => 'boolean',
            'gravite'        => 'sometimes|in:faible,moyen,grave,tres_grave',
            'description'    => 'sometimes|string|max:1000',
        ]);

        $wasNotified = $incident->parent_notifie;

        $incident->update($validated);

        // Notifier le parent si la notification vient d'être activée
        if (!$wasNotified && $incident->parent_notifie) {
            $this->notifyParent($incident);
        }

        return back()->with('success', 'Incident mis à jour.');
    }

    public function destroy(IncidentDisciplinaire $incident): RedirectResponse
    {
        $this->authorize('incidents.saisir');

        $this->checkEtablissement($incident);

        $incident->delete();

        return back()->with('success', 'Incident supprimé.');
    }

    public function elevesParClasse(Request $request): JsonResponse
    {
        $etablissementId = auth()->user()->etablissement_id;

        $classeId = $request->get('classe_id');

        Classe::where('id', $classeId)
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();

        $eleves = Inscription::where('classe_id', $classeId)
            ->where('statut', 'active')
            ->with('eleve:id,nom,prenom,matricule')
            ->orderBy('numero_ordre')
            ->get()
            ->map(fn($i) => $i->eleve);

        return response()->json($eleves);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function checkEtablissement(IncidentDisciplinaire $incident): void
    {
        $etablissementId = auth()->user()->etablissement_id;

        $incident->loadMissing(['classe', 'eleve']);

        if ($incident->classe) {
            abort_if($incident->classe->etablissement_id !== $etablissementId, 403);
        } else {
            abort_if($incident->eleve->etablissement_id !== $etablissementId, 403);
        }
    }

    private function notifyParent(IncidentDisciplinaire $incident): void
    {
        $incident->loadMissing('eleve');
        $eleve = $incident->eleve;

        if (!$eleve) {
            return;
        }

        // Chercher le parent principal avec un compte utilisateur
        $parent = $eleve->parents()
            ->wherePivot('est_principal', true)
            ->whereNotNull('parents_eleves.user_id')
            ->first();

        // Sinon, n'importe quel parent avec un compte
        if (!$parent) {
            $parent = $eleve->parents()
                ->whereNotNull('parents_eleves.user_id')
                ->first();
        }

        if (!$parent?->user_id) {
            return;
        }

        $graviteLabels = [
            'faible'     => 'faible',
            'moyen'      => 'moyen',
            'grave'      => 'grave',
            'tres_grave' => 'très grave',
        ];
        $niveauLabel = $graviteLabels[$incident->gravite] ?? $incident->gravite;

        Notification::create([
            'user_dest_id' => $parent->user_id,
            'canal'        => 'inapp',
            'titre'        => 'Incident disciplinaire signalé',
            'message'      => sprintf(
                'Un incident de gravité %s a été signalé pour votre enfant %s %s : %s',
                $niveauLabel,
                $eleve->prenom,
                $eleve->nom,
                $incident->description
            ),
            'statut'       => 'queued',
            'objet_type'   => 'IncidentDisciplinaire',
            'objet_id'     => $incident->id,
        ]);
    }
}
