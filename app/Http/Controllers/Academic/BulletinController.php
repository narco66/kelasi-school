<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\CoefficientMatiere;
use App\Domains\Academic\Models\DecisionAnnuelle;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\Periode;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\People\Models\Inscription;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftware\QrCode\Facades\QrCode;

class BulletinController extends Controller
{
    // ─── Public pages ─────────────────────────────────────────────────────────

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Bulletin::class);

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $query = Bulletin::with([
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
                'periode:id,libelle',
            ])
            ->whereHas('classe', fn($q) => $q->where('etablissement_id', $etablissementId));

        if ($classeId = $request->get('classe_id')) {
            $query->where('classe_id', $classeId);
        }
        if ($periodeId = $request->get('periode_id')) {
            $query->where('periode_id', $periodeId);
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        if ($anneeId = $request->get('annee_scolaire_id')) {
            $query->where('annee_scolaire_id', $anneeId);
        } elseif ($anneeActive) {
            $query->where('annee_scolaire_id', $anneeActive->id);
        }

        $bulletins = $query->orderBy('rang_general')
            ->paginate(25)
            ->withQueryString();

        $classes = $anneeActive
            ? Classe::where('annee_scolaire_id', $anneeActive->id)
                ->where('etablissement_id', $etablissementId)
                ->orderBy('libelle')
                ->get(['id', 'libelle'])
            : collect();

        $periodes = $anneeActive
            ? Periode::where('annee_scolaire_id', $anneeActive->id)
                ->orderBy('rang')
                ->get(['id', 'libelle', 'rang'])
            : collect();

        return Inertia::render('Academic/Bulletins/Index', [
            'bulletins'   => $bulletins,
            'classes'     => $classes,
            'periodes'    => $periodes,
            'anneeActive' => $anneeActive,
            'filters'     => $request->only('classe_id', 'periode_id', 'annee_scolaire_id', 'type'),
        ]);
    }

    public function show(Bulletin $bulletin): Response
    {
        $this->authorize('view', $bulletin);
        $bulletin->loadMissing('classe');

        $bulletin->load([
            'eleve',
            'classe.niveau.cycle',
            'anneeScolaire',
            'periode',
            'validateur:id,nom,prenom',
            'decision',
        ]);

        $matiereCoeffs = $this->matiereCoeffsFor($bulletin->classe, $bulletin->annee_scolaire_id);

        $isAnnuel = $bulletin->type === 'annuel';
        $lignes   = $isAnnuel
            ? $this->buildLignesAnnuel($bulletin, $matiereCoeffs)
            : $this->buildLignesPeriodique($bulletin, $matiereCoeffs);

        // Periods list for the annual header
        $periodes = Periode::where('annee_scolaire_id', $bulletin->annee_scolaire_id)
            ->orderBy('rang')
            ->get(['id', 'libelle', 'rang']);

        return Inertia::render('Academic/Bulletins/Show', [
            'bulletin' => $bulletin,
            'lignes'   => $lignes,
            'periodes' => $periodes,
            'isAnnuel' => $isAnnuel,
        ]);
    }

    // ─── Workflow mutations ───────────────────────────────────────────────────

    public function generate(Request $request): RedirectResponse
    {
        $this->authorize('bulletins.generer');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'         => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
            'periode_id'        => 'required|exists:periodes,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();
        $this->authorize('view', $classe);

        $inscriptions = Inscription::where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->where('statut', 'active')
            ->with('eleve:id,nom,prenom')
            ->get();

        abort_if($inscriptions->isEmpty(), 422, 'Aucun élève inscrit dans cette classe pour cette année.');

        $matiereCoeffs = $this->matiereCoeffsFor($classe, $validated['annee_scolaire_id']);

        $evaluations = Evaluation::where('classe_id', $classe->id)
            ->where('periode_id', $validated['periode_id'])
            ->whereIn('statut', ['valide', 'verrouille'])
            ->with('typeEvaluation:id,poids')
            ->get();

        $allNotes = Note::whereIn('evaluation_id', $evaluations->pluck('id'))
            ->get()
            ->groupBy(fn($n) => $n->evaluation_id . '_' . $n->eleve_id);

        $effectif = $inscriptions->count();
        $moyennes = [];

        foreach ($inscriptions as $insc) {
            $eleveId       = $insc->eleve_id;
            $sommePonderee = 0;
            $sommeCoeffs   = 0;

            foreach ($matiereCoeffs as $mc) {
                $matEvals = $evaluations->where('matiere_id', $mc->matiere_id);
                if ($matEvals->isEmpty()) {
                    continue;
                }

                $sommePoids = 0;
                $sommeNotes = 0;

                foreach ($matEvals as $eval) {
                    $key   = $eval->id . '_' . $eleveId;
                    $note  = $allNotes->get($key)?->first();
                    $poids = (float) $eval->typeEvaluation->poids;

                    if ($note === null) {
                        $sommeNotes += 0.0;
                        $sommePoids += $poids;
                    } elseif ($note->code_absence === 'ABS') {
                        $sommeNotes += 0.0;
                        $sommePoids += $poids;
                    } elseif (in_array($note->code_absence, ['EXC', 'NE'])) {
                        // neutralisé — pas dans la pondération
                    } else {
                        $noteNorm    = ((float) $note->valeur / (float) $eval->bareme) * 20;
                        $sommeNotes += $noteNorm * $poids;
                        $sommePoids += $poids;
                    }
                }

                if ($sommePoids > 0) {
                    $moyMatiere     = $sommeNotes / $sommePoids;
                    $sommePonderee += $moyMatiere * (float) $mc->coefficient;
                    $sommeCoeffs   += (float) $mc->coefficient;
                }
            }

            $moyennes[$eleveId] = $sommeCoeffs > 0 ? round($sommePonderee / $sommeCoeffs, 2) : null;
        }

        [$moyMin, $moyMax, $moyMoy, $ranks] = $this->computeStats($moyennes);

        foreach ($inscriptions as $insc) {
            $eleveId = $insc->eleve_id;
            Bulletin::updateOrCreate(
                [
                    'eleve_id'          => $eleveId,
                    'annee_scolaire_id' => $validated['annee_scolaire_id'],
                    'periode_id'        => $validated['periode_id'],
                    'type'              => 'periodique',
                ],
                [
                    'classe_id'          => $classe->id,
                    'moyenne_generale'   => $moyennes[$eleveId],
                    'rang_general'       => $ranks[$eleveId] ?? null,
                    'effectif_classe'    => $effectif,
                    'moyenne_classe_min' => $moyMin,
                    'moyenne_classe_max' => $moyMax,
                    'moyenne_classe_moy' => $moyMoy,
                    'statut'             => 'previsualise',
                    'date_generation'    => now(),
                ]
            );
        }
        $this->auditAction('academic.bulletin.generate_periodic_batch', 'Bulletin', null, [
            'classe_id' => $classe->id,
            'annee_scolaire_id' => (int) $validated['annee_scolaire_id'],
            'periode_id' => (int) $validated['periode_id'],
            'effectif' => $effectif,
        ]);

        return redirect()->route('bulletins.index', [
            'classe_id'  => $classe->id,
            'periode_id' => $validated['periode_id'],
        ])->with('success', "Bulletins générés pour {$effectif} élève(s).");
    }

    public function generateAnnuel(Request $request): RedirectResponse
    {
        $this->authorize('bulletins.generer');

        $etablissementId = auth()->user()->etablissement_id;

        $validated = $request->validate([
            'classe_id'         => 'required|exists:classes,id',
            'annee_scolaire_id' => 'required|exists:annees_scolaires,id',
        ]);

        $classe = Classe::where('id', $validated['classe_id'])
            ->where('etablissement_id', $etablissementId)
            ->firstOrFail();
        $this->authorize('view', $classe);

        $periodes = Periode::where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->orderBy('rang')
            ->get();

        abort_if($periodes->isEmpty(), 422, 'Aucune période définie pour cette année scolaire.');

        $inscriptions = Inscription::where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
            ->where('statut', 'active')
            ->get();

        abort_if($inscriptions->isEmpty(), 422, 'Aucun élève inscrit dans cette classe pour cette année.');

        $effectif = $inscriptions->count();
        $moyennes = [];

        foreach ($inscriptions as $insc) {
            $eleveId    = $insc->eleve_id;
            $sommePerio = 0;
            $countPerio = 0;

            foreach ($periodes as $periode) {
                $pb = Bulletin::where('eleve_id', $eleveId)
                    ->where('classe_id', $classe->id)
                    ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
                    ->where('periode_id', $periode->id)
                    ->where('type', 'periodique')
                    ->first();

                if ($pb && $pb->moyenne_generale !== null) {
                    $sommePerio += (float) $pb->moyenne_generale;
                    $countPerio++;
                }
            }

            $moyennes[$eleveId] = $countPerio > 0 ? round($sommePerio / $countPerio, 2) : null;
        }

        [$moyMin, $moyMax, $moyMoy, $ranks] = $this->computeStats($moyennes);

        foreach ($inscriptions as $insc) {
            $eleveId = $insc->eleve_id;

            // NULL periode_id → manual find-or-create (MySQL NULLs not equal in UNIQUE)
            $bulletin = Bulletin::where('eleve_id', $eleveId)
                ->where('annee_scolaire_id', $validated['annee_scolaire_id'])
                ->where('classe_id', $classe->id)
                ->where('type', 'annuel')
                ->whereNull('periode_id')
                ->first();

            $data = [
                'classe_id'          => $classe->id,
                'moyenne_generale'   => $moyennes[$eleveId],
                'rang_general'       => $ranks[$eleveId] ?? null,
                'effectif_classe'    => $effectif,
                'moyenne_classe_min' => $moyMin,
                'moyenne_classe_max' => $moyMax,
                'moyenne_classe_moy' => $moyMoy,
                'statut'             => 'previsualise',
                'date_generation'    => now(),
            ];

            if ($bulletin) {
                $bulletin->update($data);
            } else {
                Bulletin::create(array_merge($data, [
                    'eleve_id'          => $eleveId,
                    'annee_scolaire_id' => $validated['annee_scolaire_id'],
                    'periode_id'        => null,
                    'type'              => 'annuel',
                ]));
            }
        }
        $this->auditAction('academic.bulletin.generate_annual_batch', 'Bulletin', null, [
            'classe_id' => $classe->id,
            'annee_scolaire_id' => (int) $validated['annee_scolaire_id'],
            'effectif' => $effectif,
            'periodes_count' => $periodes->count(),
        ]);

        return redirect()->route('bulletins.index', [
            'classe_id' => $classe->id,
            'type'      => 'annuel',
        ])->with('success', "Bulletins annuels générés pour {$effectif} élève(s).");
    }

    public function validate(Bulletin $bulletin): RedirectResponse
    {
        $this->authorize('validateBulletin', $bulletin);
        $bulletin->loadMissing('classe');
        abort_if($bulletin->statut !== 'previsualise', 422, 'Statut invalide.');

        $old = $bulletin->toArray();
        $bulletin->update([
            'statut'             => 'valide',
            'user_validateur_id' => auth()->id(),
        ]);
        $this->auditAction('academic.bulletin.validate', $bulletin, $old, $bulletin->fresh()->toArray());

        return back()->with('success', 'Bulletin validé.');
    }

    public function lock(Bulletin $bulletin): RedirectResponse
    {
        $this->authorize('lock', $bulletin);
        $bulletin->loadMissing('classe');
        abort_if($bulletin->statut !== 'valide', 422, 'Statut invalide.');

        $old = $bulletin->toArray();
        $bulletin->update(['statut' => 'verrouille']);
        $this->auditAction('academic.bulletin.lock', $bulletin, $old, $bulletin->fresh()->toArray());

        return back()->with('success', 'Bulletin verrouillé.');
    }

    public function saveDecision(Request $request, Bulletin $bulletin): RedirectResponse
    {
        $this->authorize('saveDecision', $bulletin);
        $bulletin->loadMissing('classe');
        abort_if($bulletin->type !== 'annuel', 422, 'La décision ne s\'applique qu\'aux bulletins annuels.');

        $validated = $request->validate([
            'decision'      => 'required|in:admis,admis_reserves,redouble,oriente',
            'mention'       => 'nullable|string|max:100',
            'justification' => 'nullable|string|max:500',
        ]);

        $existingDecision = DecisionAnnuelle::where('bulletin_id', $bulletin->id)->first();
        $decision = DecisionAnnuelle::updateOrCreate(
            ['bulletin_id' => $bulletin->id],
            array_merge($validated, ['user_id' => auth()->id()])
        );
        $this->auditAction(
            'academic.bulletin.decision.save',
            $bulletin,
            $existingDecision?->toArray(),
            $decision->fresh()->toArray(),
            $validated['justification'] ?? null
        );

        return back()->with('success', 'Décision annuelle enregistrée.');
    }

    public function saveAppreciation(Request $request, Bulletin $bulletin): RedirectResponse
    {
        $this->authorize('updateAppreciation', $bulletin);
        $bulletin->loadMissing('classe');

        $validated = $request->validate([
            'appreciation_generale'  => 'nullable|string|max:500',
            'appreciation_direction' => 'nullable|string|max:500',
        ]);

        $old = $bulletin->toArray();
        $bulletin->update($validated);
        $this->auditAction('academic.bulletin.appreciation.update', $bulletin, $old, $bulletin->fresh()->toArray());

        return back()->with('success', 'Appréciations enregistrées.');
    }

    public function pdf(Bulletin $bulletin): mixed
    {
        $this->authorize('download', $bulletin);
        $bulletin->loadMissing('classe');

        $bulletin->load([
            'eleve',
            'classe.niveau.cycle',
            'anneeScolaire',
            'periode',
            'validateur:id,nom,prenom',
            'decision',
        ]);

        $this->ensureVerificationCode($bulletin);
        $bulletin->refresh();

        $etablissement = Etablissement::find(auth()->user()->etablissement_id);

        $matiereCoeffs = $this->matiereCoeffsFor($bulletin->classe, $bulletin->annee_scolaire_id);
        $isAnnuel      = $bulletin->type === 'annuel';
        $lignes        = $isAnnuel
            ? $this->buildLignesAnnuel($bulletin, $matiereCoeffs)
            : $this->buildLignesPeriodique($bulletin, $matiereCoeffs);

        $periodes = Periode::where('annee_scolaire_id', $bulletin->annee_scolaire_id)
            ->orderBy('rang')
            ->get(['id', 'libelle', 'rang']);

        // QR code → base64 PNG
        $verifyUrl = route('verification.public', $bulletin->code_verification);
        $qrPng     = QrCode::format('png')->size(120)->generate($verifyUrl);
        $qrBase64  = 'data:image/png;base64,' . base64_encode($qrPng);

        // Logo → base64
        $logoBase64 = null;
        if ($etablissement->logo_path) {
            $logoPath = storage_path('app/public/' . $etablissement->logo_path);
            if (file_exists($logoPath)) {
                $mime       = mime_content_type($logoPath);
                $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.bulletin', [
            'bulletin'      => $bulletin,
            'etablissement' => $etablissement,
            'lignes'        => $lignes,
            'periodes'      => $periodes,
            'isAnnuel'      => $isAnnuel,
            'qrBase64'      => $qrBase64,
            'logoBase64'    => $logoBase64,
            'verifyUrl'     => $verifyUrl,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption('defaultFont', 'DejaVu Sans')
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isRemoteEnabled', false);

        $rang     = $isAnnuel ? 'annuel' : ('p' . ($bulletin->periode?->rang ?? ''));
        $filename = 'bulletin_' . $rang . '_' . ($bulletin->eleve->matricule ?? $bulletin->eleve_id) . '.pdf';

        return $pdf->download($filename);
    }

    public function verify(string $code): Response
    {
        $bulletin = Bulletin::where('code_verification', $code)
            ->with([
                'eleve:id,nom,prenom,matricule',
                'classe:id,libelle',
                'anneeScolaire:id,libelle,code',
                'periode:id,libelle',
                'decision',
            ])
            ->first();

        if (! $bulletin) {
            return Inertia::render('Academic/Bulletins/Verify', [
                'valid'   => false,
                'message' => 'Code de vérification invalide ou introuvable.',
            ]);
        }

        $expected = hash('sha256', implode('|', [
            $bulletin->id,
            $bulletin->eleve_id,
            $bulletin->classe_id,
            $bulletin->annee_scolaire_id,
            $bulletin->moyenne_generale,
            $bulletin->code_verification,
            config('app.key'),
        ]));

        $intact = hash_equals($expected, (string) $bulletin->hash_signature);

        return Inertia::render('Academic/Bulletins/Verify', [
            'valid'   => $intact,
            'message' => $intact
                ? 'Bulletin authentique — intégrité vérifiée.'
                : 'Signature invalide — ce document a peut-être été falsifié.',
            'bulletin' => $intact ? [
                'eleve'            => $bulletin->eleve,
                'classe'           => $bulletin->classe,
                'annee_scolaire'   => $bulletin->anneeScolaire,
                'periode'          => $bulletin->periode,
                'type'             => $bulletin->type,
                'moyenne_generale' => $bulletin->moyenne_generale,
                'rang_general'     => $bulletin->rang_general,
                'effectif_classe'  => $bulletin->effectif_classe,
                'statut'           => $bulletin->statut,
                'date_generation'  => $bulletin->date_generation,
                'decision'         => $bulletin->decision,
            ] : null,
        ]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function matiereCoeffsFor(Classe $classe, int $anneeId): Collection
    {
        $coefficients = CoefficientMatiere::where('annee_scolaire_id', $anneeId)
            ->where(function ($q) use ($classe) {
                $q->where('classe_id', $classe->id)
                  ->orWhere('niveau_id', $classe->niveau_id);
            })
            ->with('matiere:id,libelle,code,couleur')
            ->get();

        $matiereCoeffs = collect();
        foreach ($coefficients as $coeff) {
            $existing = $matiereCoeffs->firstWhere('matiere_id', $coeff->matiere_id);
            if (! $existing || $coeff->classe_id !== null) {
                $matiereCoeffs = $matiereCoeffs->reject(fn($c) => $c->matiere_id === $coeff->matiere_id);
                $matiereCoeffs->push($coeff);
            }
        }

        return $matiereCoeffs;
    }

    private function buildLignesPeriodique(Bulletin $bulletin, Collection $matiereCoeffs): Collection
    {
        $evaluations = Evaluation::where('classe_id', $bulletin->classe_id)
            ->where('periode_id', $bulletin->periode_id)
            ->whereIn('statut', ['valide', 'verrouille'])
            ->with('typeEvaluation:id,libelle,poids')
            ->get();

        $notes = Note::whereIn('evaluation_id', $evaluations->pluck('id'))
            ->where('eleve_id', $bulletin->eleve_id)
            ->get()
            ->keyBy('evaluation_id');

        return $matiereCoeffs->map(function ($mc) use ($evaluations, $notes) {
            $matEvals   = $evaluations->where('matiere_id', $mc->matiere_id);
            $sommePoids = 0;
            $sommeNotes = 0;

            $evalDetails = $matEvals->map(function ($eval) use ($notes, &$sommePoids, &$sommeNotes) {
                $note  = $notes->get($eval->id);
                $poids = (float) $eval->typeEvaluation->poids;

                if ($note === null) {
                    $sommeNotes += 0.0;
                    $sommePoids += $poids;
                } elseif ($note->code_absence === 'ABS') {
                    $sommeNotes += 0.0;
                    $sommePoids += $poids;
                } elseif (in_array($note->code_absence, ['EXC', 'NE'])) {
                    // neutralisé
                } else {
                    $noteNorm    = ((float) $note->valeur / (float) $eval->bareme) * 20;
                    $sommeNotes += $noteNorm * $poids;
                    $sommePoids += $poids;
                }

                return [
                    'type_libelle'   => $eval->typeEvaluation->libelle,
                    'bareme'         => $eval->bareme,
                    'valeur'         => $note?->valeur,
                    'code_absence'   => $note?->code_absence,
                    'est_rattrapage' => (bool) ($note?->est_rattrapage),
                ];
            })->values();

            $moyenne = $sommePoids > 0 ? round($sommeNotes / $sommePoids, 2) : null;

            return [
                'matiere'     => $mc->matiere,
                'coefficient' => $mc->coefficient,
                'evaluations' => $evalDetails,
                'moyenne'     => $moyenne,
            ];
        })->sortBy('matiere.libelle')->values();
    }

    private function buildLignesAnnuel(Bulletin $bulletin, Collection $matiereCoeffs): Collection
    {
        $periodicBulletins = Bulletin::where('eleve_id', $bulletin->eleve_id)
            ->where('annee_scolaire_id', $bulletin->annee_scolaire_id)
            ->where('classe_id', $bulletin->classe_id)
            ->where('type', 'periodique')
            ->with('periode:id,libelle,rang')
            ->get()
            ->sortBy('periode.rang');

        // Map: periodeId → [matiereId → moyenne]
        $periodeAverages = [];
        $periodesMap     = [];

        foreach ($periodicBulletins as $pb) {
            $periodesMap[$pb->periode_id] = $pb->periode;
            $lignes = $this->buildLignesPeriodique($pb, $matiereCoeffs);
            foreach ($lignes as $ligne) {
                $periodeAverages[$pb->periode_id][$ligne['matiere']->id] = $ligne['moyenne'];
            }
        }

        return $matiereCoeffs->map(function ($mc) use ($periodesMap, $periodeAverages) {
            $periodeMoyennes = [];
            $somme           = 0;
            $count           = 0;

            foreach ($periodesMap as $periodeId => $periode) {
                $moy = $periodeAverages[$periodeId][$mc->matiere_id] ?? null;
                $periodeMoyennes[] = [
                    'periode_id'      => $periodeId,
                    'periode_libelle' => $periode->libelle,
                    'moyenne'         => $moy,
                ];
                if ($moy !== null) {
                    $somme += $moy;
                    $count++;
                }
            }

            return [
                'matiere'          => $mc->matiere,
                'coefficient'      => $mc->coefficient,
                'periode_moyennes' => $periodeMoyennes,
                'moyenne_annuelle' => $count > 0 ? round($somme / $count, 2) : null,
            ];
        })->sortBy('matiere.libelle')->values();
    }

    private function ensureVerificationCode(Bulletin $bulletin): void
    {
        if ($bulletin->code_verification) {
            return;
        }

        $code = strtoupper(Str::random(12));
        $hash = hash('sha256', implode('|', [
            $bulletin->id,
            $bulletin->eleve_id,
            $bulletin->classe_id,
            $bulletin->annee_scolaire_id,
            $bulletin->moyenne_generale,
            $code,
            config('app.key'),
        ]));

        $bulletin->update([
            'code_verification' => $code,
            'hash_signature'    => $hash,
        ]);
    }

    /**
     * @return array{0: float|null, 1: float|null, 2: float|null, 3: array}
     */
    private function computeStats(array $moyennes): array
    {
        $valid  = collect($moyennes)->filter(fn($m) => $m !== null)->values();
        $moyMin = $valid->isNotEmpty() ? $valid->min() : null;
        $moyMax = $valid->isNotEmpty() ? $valid->max() : null;
        $moyMoy = $valid->isNotEmpty() ? round($valid->avg(), 2) : null;

        arsort($moyennes);
        $position = 0;
        $prevMoy  = PHP_INT_MAX;
        $prevRang = 1;
        $ranks    = [];

        foreach ($moyennes as $eleveId => $moy) {
            $position++;
            if ($moy === null) {
                $ranks[$eleveId] = null;
                continue;
            }
            if ((float) $moy === (float) $prevMoy) {
                $ranks[$eleveId] = $prevRang;
            } else {
                $ranks[$eleveId] = $position;
                $prevRang        = $position;
                $prevMoy         = $moy;
            }
        }

        return [$moyMin, $moyMax, $moyMoy, $ranks];
    }
}
