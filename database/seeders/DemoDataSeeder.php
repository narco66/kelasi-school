<?php

namespace Database\Seeders;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\CoefficientMatiere;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Matiere;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\Periode;
use App\Domains\Academic\Models\TypeEvaluation;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Comms\Models\Notification as SchoolNotif;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Cycle;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Core\Models\Niveau;
use App\Domains\Finance\Models\Caisse;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Frais;
use App\Domains\Finance\Models\Paiement;
use App\Domains\Finance\Models\TarificationFrais;
use App\Domains\People\Models\Absence;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Enseignant;
use App\Domains\People\Models\Inscription;
use App\Domains\People\Models\ParentEleve;
use App\Domains\Timetable\Models\CreneauHoraire;
use App\Domains\Timetable\Models\Seance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    // ── Static name banks ─────────────────────────────────────────────────────

    private const FAMILLES = [
        'Kasongo','Mbuyi','Mukeba','Muteba','Kabila','Kasumba','Mwamba','Kalonda',
        'Kitenge','Kabongo','Ilunga','Numbi','Tshimanga','Mutombo','Mbala','Kanda',
        'Kamwanga','Nzuzi','Buakasa','Tshilumba','Banza','Yumba','Mupala','Kafuti',
        'Lufuma','Kibinda','Kongolo','Nkutu','Lubamba','Mpiana','Mutanda','Kanyinda',
        'Kalenga','Kibwe','Musanga','Balume','Kabuya','Kalonji','Lukusa','Masengo',
    ];

    private const PRENOMS_M = [
        'Jean','Pierre','Paul','Emmanuel','David','Michel','François','Patrick',
        'Lucien','André','Robert','Marcel','Laurent','Antoine','Mathieu','Nicolas',
        'Victor','Henri','Samuel','Daniel','Benjamin','Joseph','Isaac','Simon',
        'Thomas','Émile','Serge','Cédric','Alain','Gilles',
    ];

    private const PRENOMS_F = [
        'Marie','Jeanne','Sophie','Claire','Yvette','Martine','Berthe','Chantal',
        'Virginie','Denise','Alphonsine','Brigitte','Christine','Catherine','Isabelle',
        'Julie','Nicole','Sylvie','Monique','Véronique','Patricia','Françoise',
        'Nathalie','Sandrine','Caroline','Hélène','Stéphanie','Amélie','Rebecca','Esther',
    ];

    private const APPRECIATIONS = [
        'high' => ['Excellent! Continuez ainsi.','Très bien! Félicitations.','Travail remarquable.','Résultats très satisfaisants.'],
        'mid'  => ['Bien. Des efforts à maintenir.','Assez bien. Peut mieux faire.','Des progrès sont visibles.','Encourageant!'],
        'low'  => ['Insuffisant. Doit travailler davantage.','Des efforts supplémentaires requis.','Résultats à améliorer.','Soutien conseillé.'],
    ];

    // ── Counters ──────────────────────────────────────────────────────────────

    private int $eleveSeq   = 1;
    private int $factureSeq = 1;
    private int $recuSeq    = 1;

    // ─────────────────────────────────────────────────────────────────────────
    //  ENTRY POINT
    // ─────────────────────────────────────────────────────────────────────────

    public function run(): void
    {
        if (Eleve::count() >= 50) {
            $this->command?->warn('DemoDataSeeder: déjà peuplé (' . Eleve::count() . ' élèves). Ignoré.');
            return;
        }

        set_time_limit(600);

        // ── Load infra created by EtablissementSeeder ─────────────────────────
        $etab  = Etablissement::firstOrFail();
        $annee = AnneeScolaire::where('etablissement_id', $etab->id)
            ->where('statut', 'active')->firstOrFail();

        $niveaux  = Niveau::whereHas('cycle', fn ($q) => $q->where('etablissement_id', $etab->id))
            ->get()->keyBy('libelle');

        $periodes      = Periode::where('annee_scolaire_id', $annee->id)->orderBy('rang')->get();
        $t1            = $periodes->firstWhere('rang', 1);
        $t2            = $periodes->firstWhere('rang', 2);
        $typeEvals     = TypeEvaluation::where('etablissement_id', $etab->id)->get()->keyBy('libelle');
        $typeDevoir    = $typeEvals->get('Devoir')      ?? $typeEvals->first();
        $typeCompo     = $typeEvals->get('Composition') ?? $typeEvals->skip(1)->first();
        $typeControle  = $typeEvals->get('Contrôle');

        $admin     = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $direction = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'direction'))->firstOrFail();
        $comptable = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'comptable'))->firstOrFail();

        $primaire   = Cycle::where('etablissement_id', $etab->id)->where('libelle', 'Primaire')->firstOrFail();
        $secondaire = Cycle::where('etablissement_id', $etab->id)->where('libelle', 'Secondaire')->firstOrFail();

        // ── 1. Teachers ───────────────────────────────────────────────────────
        $this->command?->info('1/13 – Enseignants...');
        $teachers = $this->seedTeachers($etab);

        // ── 2. Matières secondaire ────────────────────────────────────────────
        $this->command?->info('2/13 – Matières...');
        $this->seedMatieresSecondaire($etab->id, $secondaire->id);

        $matPrimaire   = Matiere::where('etablissement_id', $etab->id)
            ->where('cycle_id', $primaire->id)->get()->keyBy('code');
        $matSecondaire = Matiere::where('etablissement_id', $etab->id)
            ->where('cycle_id', $secondaire->id)->get()->keyBy('code');

        // ── 3. Classes ────────────────────────────────────────────────────────
        $this->command?->info('3/13 – Classes...');
        $classes = $this->seedClasses($etab, $annee, $niveaux, $teachers, $direction);

        // ── 4. Coefficients ───────────────────────────────────────────────────
        $this->command?->info('4/13 – Coefficients...');
        $this->seedCoefficients($annee->id, $matPrimaire, $matSecondaire, $niveaux);

        // ── 5. Frais & Tarifications ──────────────────────────────────────────
        $this->command?->info('5/13 – Frais & tarifications...');
        $fraisRefs = $this->seedFrais($etab, $annee, $niveaux);

        // ── 6. Students + Parents + Inscriptions ──────────────────────────────
        $this->command?->info('6/13 – Élèves (' . $classes->count() . ' classes)...');
        $inscByClass = $this->seedStudents($etab, $annee, $classes, $admin);

        // ── 7. Affectations ───────────────────────────────────────────────────
        $this->command?->info('7/13 – Affectations enseignants...');
        $this->seedAffectations($annee->id, $classes, $matPrimaire, $matSecondaire,
            $primaire->id, $secondaire->id, $teachers);

        // ── 7b. Emploi du temps ───────────────────────────────────────────────
        $this->command?->info('7b/13 – Emploi du temps...');
        $this->seedTimetable($etab, $annee, $classes, $direction->id);

        // ── 8. Évaluations + Notes ────────────────────────────────────────────
        $this->command?->info('8/13 – Évaluations & notes...');
        $this->seedEvaluationsEtNotes(
            $annee->id, $classes, $matPrimaire, $matSecondaire,
            $primaire->id, $secondaire->id,
            $t1, $t2, $typeDevoir, $typeCompo, $typeControle,
            $inscByClass, $teachers, $direction->id
        );

        // ── 9. Bulletins T1 ───────────────────────────────────────────────────
        $this->command?->info('9/13 – Bulletins T1...');
        $this->seedBulletins($annee->id, $classes, $t1, $inscByClass, $direction->id);

        // ── 10. Factures + Paiements ──────────────────────────────────────────
        $this->command?->info('10/13 – Factures & paiements...');
        $this->seedFactures($etab, $annee, $inscByClass, $comptable, $fraisRefs);

        // ── 11. Caisse ────────────────────────────────────────────────────────
        $this->command?->info('11/13 – Sessions de caisse...');
        $this->seedCaisses($etab, $annee, $comptable);

        // ── 12. Absences + Incidents ──────────────────────────────────────────
        $this->command?->info('12/13 – Absences & incidents...');
        $this->seedAbsencesEtIncidents($etab, $annee, $classes, $inscByClass, $direction);

        // ── 13. Notifications & Audit logs ────────────────────────────────────
        $this->command?->info('13/13 – Notifications & audit logs...');
        $this->seedNotifications($etab, $inscByClass, $comptable, $admin, $direction);
        $this->seedAuditLogs($etab, $admin, $comptable, $direction);

        // ── Summary ───────────────────────────────────────────────────────────
        $lines = [
            'Élèves'       => Eleve::where('etablissement_id', $etab->id)->count(),
            'Évaluations'  => Evaluation::count(),
            'Notes'        => Note::count(),
            'Bulletins'    => Bulletin::count(),
            'Factures'     => Facture::count(),
            'Paiements'    => Paiement::count(),
            'Absences'     => Absence::count(),
            'AuditLogs'    => AuditLog::count(),
        ];
        $this->command?->newLine();
        $this->command?->info('══════════════════════════════════════════════');
        $this->command?->info('  Données démo grandeur nature créées !');
        foreach ($lines as $label => $count) {
            $this->command?->info(sprintf('  %-15s: %d', $label, $count));
        }
        $this->command?->info('══════════════════════════════════════════════');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  1. TEACHERS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedTeachers(Etablissement $etab): \Illuminate\Support\Collection
    {
        $data = [
            ['nom'=>'Kalonda','prenom'=>'Jacques','email'=>'j.kalonda@kelasi.school',
             'specialite'=>'Mathématiques / Sciences physiques','diplome'=>'Licence en Mathématiques'],
            ['nom'=>'Nzuzi',  'prenom'=>'Sophie', 'email'=>'s.nzuzi@kelasi.school',
             'specialite'=>'Français / Littérature','diplome'=>'Licence en Lettres françaises'],
            ['nom'=>'Kibinda','prenom'=>'Albert','email'=>'a.kibinda@kelasi.school',
             'specialite'=>'Histoire-Géographie','diplome'=>'Licence en Histoire'],
            ['nom'=>'Mpiana', 'prenom'=>'Claire', 'email'=>'c.mpiana@kelasi.school',
             'specialite'=>'Anglais / Langues étrangères','diplome'=>'Licence en Langues modernes'],
            ['nom'=>'Balume', 'prenom'=>'Victor', 'email'=>'v.balume@kelasi.school',
             'specialite'=>'Physique-Chimie / SVT','diplome'=>'Licence en Sciences naturelles'],
        ];

        $teachers = collect();

        // Include original prof (Paul Muteba) created by EtablissementSeeder
        $profPaul = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'enseignant'))->first();
        if ($profPaul) {
            Enseignant::firstOrCreate(
                ['user_id' => $profPaul->id, 'etablissement_id' => $etab->id],
                ['specialite' => 'Arts plastiques / EPS', 'diplome' => 'Licence en Arts', 'type_contrat' => 'CDI', 'charge_horaire_max' => 20]
            );
            $teachers->put($profPaul->id, $profPaul);
        }

        foreach ($data as $td) {
            $user = User::firstOrCreate(
                ['etablissement_id' => $etab->id, 'email' => $td['email']],
                ['nom' => $td['nom'], 'prenom' => $td['prenom'], 'password' => Hash::make('password'), 'statut' => 'actif']
            );
            $user->syncRoles(['enseignant']);

            Enseignant::firstOrCreate(
                ['user_id' => $user->id, 'etablissement_id' => $etab->id],
                [
                    'specialite'         => $td['specialite'],
                    'diplome'            => $td['diplome'],
                    'type_contrat'       => 'CDI',
                    'charge_horaire_max' => 22,
                    'date_embauche'      => now()->subYears(rand(2, 12))->subDays(rand(0, 300))->toDateString(),
                ]
            );

            $teachers->put($user->id, $user);
        }

        // Secretary
        $sec = User::firstOrCreate(
            ['etablissement_id' => $etab->id, 'email' => 'secretariat@kelasi.school'],
            ['nom' => 'Yumba', 'prenom' => 'Martine', 'password' => Hash::make('password'), 'statut' => 'actif']
        );
        $sec->syncRoles(['secretariat']);

        // Surveillant général
        $surv = User::firstOrCreate(
            ['etablissement_id' => $etab->id, 'email' => 'surveillance@kelasi.school'],
            ['nom' => 'Tshilumba', 'prenom' => 'Bernard', 'password' => Hash::make('password'), 'statut' => 'actif']
        );
        $surv->syncRoles(['surveillant_general']);

        return $teachers;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  2. MATIÈRES SECONDAIRE
    // ─────────────────────────────────────────────────────────────────────────

    private function seedMatieresSecondaire(int $etabId, int $cycleId): void
    {
        $matieres = [
            ['code' => 'ANGL',  'libelle' => 'Anglais',          'type' => 'fondamentale', 'couleur' => '#3b82f6'],
            ['code' => 'SCI',   'libelle' => 'Sciences',         'type' => 'fondamentale', 'couleur' => '#22c55e'],
            ['code' => 'PHYCH', 'libelle' => 'Physique-Chimie',  'type' => 'fondamentale', 'couleur' => '#f97316'],
            ['code' => 'SVT',   'libelle' => 'SVT',              'type' => 'fondamentale', 'couleur' => '#84cc16'],
            ['code' => 'EPS',   'libelle' => 'EPS',              'type' => 'activite',     'couleur' => '#06b6d4'],
        ];

        foreach ($matieres as $m) {
            Matiere::firstOrCreate(
                ['etablissement_id' => $etabId, 'code' => $m['code']],
                array_merge($m, ['cycle_id' => $cycleId, 'etablissement_id' => $etabId])
            );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  3. CLASSES
    // ─────────────────────────────────────────────────────────────────────────

    private function seedClasses(
        Etablissement $etab, AnneeScolaire $annee,
        \Illuminate\Support\Collection $niveaux,
        \Illuminate\Support\Collection $teachers,
        User $direction
    ): \Illuminate\Support\Collection {
        // Get teacher IDs by specialty index
        $tList = $teachers->values();
        $getT  = fn (int $i) => $tList->get($i % $tList->count());

        $specs = [
            // libelle classe         niveau libelle        capacité  prof principal
            ['CE1 A',  'CE1',         28,  $getT(0)],
            ['CE2 A',  'CE2',         30,  $getT(1)],
            ['CM2 A',  'CM2',         25,  $getT(2)],
            ['6e A',   '6e',          35,  $getT(0)],   // already exists from EtablissementSeeder
            ['6e B',   '6e',          32,  $getT(1)],
            ['5e A',   '5e',          30,  $getT(2)],
            ['4e A',   '4e',          28,  $getT(3)],
            ['3e A',   '3e',          25,  $getT(4)],
            ['Tle A',  'Terminale',   22,  $direction],
        ];

        $classes = collect();

        foreach ($specs as [$libelle, $niveauLibelle, $capacite, $profPrincipal]) {
            $niveau = $niveaux->get($niveauLibelle);
            if (! $niveau) {
                continue;
            }

            $classe = Classe::firstOrCreate(
                ['etablissement_id' => $etab->id, 'annee_scolaire_id' => $annee->id, 'libelle' => $libelle],
                [
                    'niveau_id'           => $niveau->id,
                    'capacite'            => $capacite,
                    'prof_principal_user_id' => $profPrincipal?->id,
                ]
            );

            $classes->put($classe->libelle, $classe);
        }

        return $classes;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  4. COEFFICIENTS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedCoefficients(
        int $anneeId,
        \Illuminate\Support\Collection $matPrimaire,
        \Illuminate\Support\Collection $matSecondaire,
        \Illuminate\Support\Collection $niveaux
    ): void {
        // [niveauLibelle => [code => coeff]]
        $matrix = [
            // Primaire
            'CP'  => ['MATH'=>3,'FRAN'=>3,'EVE'=>2,'HIST'=>1,'ART'=>1],
            'CE1' => ['MATH'=>3,'FRAN'=>3,'EVE'=>2,'HIST'=>2,'ART'=>1],
            'CE2' => ['MATH'=>3,'FRAN'=>3,'EVE'=>2,'HIST'=>2,'ART'=>1],
            'CM1' => ['MATH'=>4,'FRAN'=>3,'EVE'=>2,'HIST'=>2,'ART'=>1],
            'CM2' => ['MATH'=>4,'FRAN'=>3,'EVE'=>2,'HIST'=>2,'ART'=>1],
            // Secondaire – shared primaire matières + new secondaire ones
            '6e'       => ['MATH'=>4,'FRAN'=>3,'HIST'=>2,'SCI'=>3,'ANGL'=>3,'EPS'=>1],
            '5e'       => ['MATH'=>4,'FRAN'=>3,'HIST'=>2,'SCI'=>3,'ANGL'=>3,'EPS'=>1],
            '4e'       => ['MATH'=>4,'FRAN'=>3,'HIST'=>2,'PHYCH'=>3,'SVT'=>2,'ANGL'=>3,'EPS'=>1],
            '3e'       => ['MATH'=>5,'FRAN'=>3,'HIST'=>2,'PHYCH'=>3,'SVT'=>2,'ANGL'=>3,'EPS'=>1],
            'Seconde'  => ['MATH'=>5,'FRAN'=>3,'HIST'=>2,'PHYCH'=>4,'SVT'=>2,'ANGL'=>3,'EPS'=>1],
            'Première' => ['MATH'=>5,'FRAN'=>3,'HIST'=>2,'PHYCH'=>4,'SVT'=>2,'ANGL'=>3,'EPS'=>1],
            'Terminale'=> ['MATH'=>6,'FRAN'=>3,'HIST'=>2,'PHYCH'=>5,'SVT'=>2,'ANGL'=>3,'EPS'=>1],
        ];

        $allMatieres = $matPrimaire->union($matSecondaire);

        foreach ($matrix as $niveauLibelle => $coeffs) {
            $niveau = $niveaux->get($niveauLibelle);
            if (! $niveau) {
                continue;
            }

            foreach ($coeffs as $code => $coeff) {
                $matiere = $allMatieres->get($code);
                if (! $matiere) {
                    continue;
                }

                CoefficientMatiere::firstOrCreate(
                    ['matiere_id' => $matiere->id, 'annee_scolaire_id' => $anneeId, 'niveau_id' => $niveau->id, 'classe_id' => null],
                    ['coefficient' => $coeff, 'obligatoire' => true]
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  5. FRAIS & TARIFICATIONS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedFrais(
        Etablissement $etab, AnneeScolaire $annee,
        \Illuminate\Support\Collection $niveaux
    ): array {
        $fraisSpecs = [
            ['code'=>'INSCR', 'libelle'=>'Frais d\'inscription', 'periodicite'=>'unique',     'montant_defaut'=>35000],
            ['code'=>'SCOL',  'libelle'=>'Scolarité annuelle',   'periodicite'=>'annuel',     'montant_defaut'=>480000],
            ['code'=>'EXAM',  'libelle'=>'Frais d\'examen',      'periodicite'=>'unique',     'montant_defaut'=>15000],
            ['code'=>'UNIF',  'libelle'=>'Frais d\'uniforme',    'periodicite'=>'unique',     'montant_defaut'=>30000],
        ];

        $fraisById = [];
        foreach ($fraisSpecs as $fs) {
            $frais = Frais::updateOrCreate(
                ['etablissement_id' => $etab->id, 'code' => $fs['code']],
                ['libelle' => $fs['libelle'], 'periodicite' => $fs['periodicite'],
                 'montant_defaut' => $fs['montant_defaut'], 'obligatoire' => true]
            );
            $fraisById[$fs['code']] = $frais;
        }

        // Tarifications par niveau (override montant)
        $tarifs = [
            // niveauLibelle => [code => montant]
            'CE1'      => ['INSCR'=>30000,'SCOL'=>420000,'EXAM'=>12000,'UNIF'=>25000],
            'CE2'      => ['INSCR'=>30000,'SCOL'=>420000,'EXAM'=>12000,'UNIF'=>25000],
            'CM1'      => ['INSCR'=>30000,'SCOL'=>420000,'EXAM'=>12000,'UNIF'=>25000],
            'CM2'      => ['INSCR'=>32000,'SCOL'=>440000,'EXAM'=>12000,'UNIF'=>25000],
            '6e'       => ['INSCR'=>35000,'SCOL'=>500000,'EXAM'=>15000,'UNIF'=>30000],
            '5e'       => ['INSCR'=>35000,'SCOL'=>500000,'EXAM'=>15000,'UNIF'=>30000],
            '4e'       => ['INSCR'=>35000,'SCOL'=>500000,'EXAM'=>15000,'UNIF'=>30000],
            '3e'       => ['INSCR'=>38000,'SCOL'=>540000,'EXAM'=>15000,'UNIF'=>30000],
            'Terminale'=> ['INSCR'=>40000,'SCOL'=>580000,'EXAM'=>18000,'UNIF'=>32000],
        ];

        foreach ($tarifs as $niveauLibelle => $montants) {
            $niveau = $niveaux->get($niveauLibelle);
            if (! $niveau) {
                continue;
            }

            foreach ($montants as $code => $montant) {
                $frais = $fraisById[$code] ?? null;
                if (! $frais) {
                    continue;
                }

                TarificationFrais::updateOrCreate(
                    ['frais_id' => $frais->id, 'annee_scolaire_id' => $annee->id, 'niveau_id' => $niveau->id, 'classe_id' => null],
                    ['montant' => $montant, 'obligatoire' => true]
                );
            }
        }

        return $fraisById;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  6. STUDENTS + PARENTS + INSCRIPTIONS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedStudents(
        Etablissement $etab, AnneeScolaire $annee,
        \Illuminate\Support\Collection $classes,
        User $admin
    ): array {
        // [classeLibelle => [ageMin, ageMax, count, niveauCode]]
        $specs = [
            'CE1 A'  => [7,  9,  25, 'CE1'],
            'CE2 A'  => [8,  10, 28, 'CE2'],
            'CM2 A'  => [10, 12, 25, 'CM2'],
            '6e A'   => [11, 13, 30, '6E'],
            '6e B'   => [11, 13, 28, '6E'],
            '5e A'   => [12, 14, 30, '5E'],
            '4e A'   => [13, 15, 28, '4E'],
            '3e A'   => [14, 16, 25, '3E'],
            'Tle A'  => [17, 19, 22, 'TLE'],
        ];

        $inscByClass = [];
        $famN = count(self::FAMILLES);
        $pMN  = count(self::PRENOMS_M);
        $pFN  = count(self::PRENOMS_F);

        foreach ($specs as $classeLibelle => [$ageMin, $ageMax, $count, $niveauCode]) {
            $classe = $classes->get($classeLibelle);
            if (! $classe) {
                continue;
            }

            $inscriptions = collect();
            $localSeq = 1;

            for ($i = 0; $i < $count; $i++) {
                $sexe   = ($i % 2 === 0) ? 'M' : 'F';
                $nom    = self::FAMILLES[$this->eleveSeq % $famN];
                $prenom = $sexe === 'M'
                    ? self::PRENOMS_M[$this->eleveSeq % $pMN]
                    : self::PRENOMS_F[$this->eleveSeq % $pFN];

                $anneeCode  = substr($annee->code, -4);
                $matricule  = sprintf('%s-%s-%03d', $anneeCode, strtoupper($niveauCode), $this->eleveSeq);
                $birthYear  = now()->year - $ageMin - rand(0, $ageMax - $ageMin);
                $birthDate  = sprintf('%d-%02d-%02d', $birthYear, rand(1, 12), rand(1, 28));

                $eleve = Eleve::firstOrCreate(
                    ['etablissement_id' => $etab->id, 'matricule' => $matricule],
                    [
                        'nom'            => $nom,
                        'prenom'         => $prenom,
                        'sexe'           => $sexe,
                        'date_naissance' => $birthDate,
                        'lieu_naissance' => $this->randomVille(),
                        'adresse'        => 'Q/' . $this->randomQuartier() . ', Kinshasa',
                        'statut'         => 'inscrit',
                    ]
                );

                // Parent
                $parentNom    = self::FAMILLES[($this->eleveSeq + 3) % $famN];
                $parentPrenom = self::PRENOMS_M[($this->eleveSeq + 5) % $pMN];
                $parent = ParentEleve::create([
                    'etablissement_id' => $etab->id,
                    'nom'              => $parentNom,
                    'prenom'           => $parentPrenom,
                    'telephone'        => '+243 8' . rand(1, 9) . ' ' . rand(100, 999) . ' ' . rand(1000, 9999),
                    'adresse'          => 'Q/' . $this->randomQuartier() . ', Kinshasa',
                    'profession'       => $this->randomProfession(),
                ]);

                DB::table('eleve_parent')->insertOrIgnore([
                    'eleve_id'       => $eleve->id,
                    'parent_id'      => $parent->id,
                    'lien'           => 'pere',
                    'est_principal'  => true,
                    'peut_consulter' => true,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                // Inscription
                $insc = Inscription::firstOrCreate(
                    ['eleve_id' => $eleve->id, 'annee_scolaire_id' => $annee->id],
                    [
                        'classe_id'      => $classe->id,
                        'date_inscription' => now()->subDays(rand(30, 90))->toDateString(),
                        'statut'         => 'active',
                        'numero_ordre'   => sprintf('%03d', $localSeq++),
                        'user_id'        => $admin->id,
                    ]
                );

                $inscriptions->push($insc);
                $this->eleveSeq++;
            }

            $inscByClass[$classe->id] = $inscriptions;
        }

        return $inscByClass;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  7. AFFECTATIONS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedAffectations(
        int $anneeId,
        \Illuminate\Support\Collection $classes,
        \Illuminate\Support\Collection $matPrimaire,
        \Illuminate\Support\Collection $matSecondaire,
        int $primCycleId,
        int $secCycleId,
        \Illuminate\Support\Collection $teachers
    ): void {
        $tList = $teachers->values();

        // Named teachers by speciality (by position in teacher list: 0=Paul, 1=Kalonda, 2=Nzuzi, 3=Kibinda, 4=Mpiana, 5=Balume)
        $profMaths    = $tList->get(1); // Kalonda
        $profFrançais = $tList->get(2); // Nzuzi
        $profHist     = $tList->get(3); // Kibinda
        $profAnglais  = $tList->get(4); // Mpiana
        $profPhyCh    = $tList->get(5); // Balume
        $profArt      = $tList->get(0); // Paul Muteba

        // matière code → teacher
        $assignPrimaire = [
            'MATH' => $profMaths,
            'FRAN' => $profFrançais,
            'EVE'  => $profHist,
            'HIST' => $profHist,
            'ART'  => $profArt,
        ];

        $assignSecondaire = [
            'MATH'  => $profMaths,
            'FRAN'  => $profFrançais,
            'HIST'  => $profHist,
            'ANGL'  => $profAnglais,
            'SCI'   => $profPhyCh,
            'PHYCH' => $profPhyCh,
            'SVT'   => $profPhyCh,
            'EPS'   => $profArt,
        ];

        foreach ($classes as $classe) {
            $isPrimaire = $classe->niveau->cycle_id === $primCycleId;
            $assign = $isPrimaire ? $assignPrimaire : $assignSecondaire;
            $matieres = $isPrimaire ? $matPrimaire : $matSecondaire->union(
                // secondary also uses MATH, FRAN, HIST from primaire pool
                $matPrimaire->only(['MATH','FRAN','HIST'])
            );

            foreach ($assign as $code => $teacher) {
                if (! $teacher) {
                    continue;
                }
                $matiere = $matieres->get($code);
                if (! $matiere) {
                    continue;
                }

                AffectationEnseignant::firstOrCreate(
                    ['user_id' => $teacher->id, 'classe_id' => $classe->id, 'matiere_id' => $matiere->id, 'annee_scolaire_id' => $anneeId],
                    []
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  7b. EMPLOI DU TEMPS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedTimetable(
        Etablissement $etab,
        AnneeScolaire $annee,
        \Illuminate\Support\Collection $classes,
        int $validateurId
    ): void {
        // ── Time slots: 6 slots/day × 5 days (lundi–vendredi) ────────────────
        $slotDefs = [
            ['07:30:00', '08:20:00'],
            ['08:20:00', '09:10:00'],
            ['09:10:00', '10:00:00'],
            ['10:20:00', '11:10:00'],   // after 20-min break
            ['11:10:00', '12:00:00'],
            ['12:00:00', '12:50:00'],
        ];

        $creneaux = collect();
        for ($jour = 1; $jour <= 5; $jour++) {
            foreach ($slotDefs as [$debut, $fin]) {
                $c = CreneauHoraire::firstOrCreate(
                    [
                        'etablissement_id'  => $etab->id,
                        'annee_scolaire_id' => $annee->id,
                        'jour_semaine'      => $jour,
                        'heure_debut'       => $debut,
                        'heure_fin'         => $fin,
                    ],
                    ['libelle' => null]
                );
                $creneaux->push($c);
            }
        }

        // Creneaux ordered: day then time (for sequential filling)
        $creneauxList = $creneaux
            ->sortBy(fn ($c) => $c->jour_semaine * 10000 + (int) str_replace(':', '', substr($c->heure_debut, 0, 5)))
            ->values();

        foreach ($classes as $classe) {
            $affectations = AffectationEnseignant::where('classe_id', $classe->id)
                ->where('annee_scolaire_id', $annee->id)
                ->get();

            if ($affectations->isEmpty()) {
                continue;
            }

            $coeffs = CoefficientMatiere::where('annee_scolaire_id', $annee->id)
                ->where('niveau_id', $classe->niveau_id)
                ->get()
                ->keyBy('matiere_id');

            // Build weighted subject queue: repeat each subject N times = coefficient (max 5)
            $queue = [];
            foreach ($affectations as $aff) {
                $coeff = min((int) ($coeffs->get($aff->matiere_id)?->coefficient ?? 2), 5);
                for ($h = 0; $h < $coeff; $h++) {
                    $queue[] = $aff;
                }
            }

            // Offset the starting creneau per class to vary layouts across classes
            $offset       = ($classe->id * 7) % $creneauxList->count();
            $usedCreneaux = [];
            $qIdx         = 0;

            for ($step = 0; $step < $creneauxList->count() && $qIdx < count($queue); $step++) {
                $creneauIdx = ($offset + $step) % $creneauxList->count();
                $creneau    = $creneauxList->get($creneauIdx);

                if (in_array($creneau->id, $usedCreneaux, true)) {
                    continue;
                }

                $aff            = $queue[$qIdx];
                $usedCreneaux[] = $creneau->id;
                $qIdx++;

                Seance::firstOrCreate(
                    [
                        'classe_id'  => $classe->id,
                        'creneau_id' => $creneau->id,
                        'statut'     => 'publie',
                    ],
                    [
                        'matiere_id'         => $aff->matiere_id,
                        'user_enseignant_id' => $aff->user_id,
                        'salle_id'           => null,
                        'version'            => 1,
                        'user_createur_id'   => $validateurId,
                        'user_validateur_id' => $validateurId,
                    ]
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  8. ÉVALUATIONS + NOTES
    // ─────────────────────────────────────────────────────────────────────────

    private function seedEvaluationsEtNotes(
        int $anneeId,
        \Illuminate\Support\Collection $classes,
        \Illuminate\Support\Collection $matPrimaire,
        \Illuminate\Support\Collection $matSecondaire,
        int $primCycleId, int $secCycleId,
        Periode $t1, ?Periode $t2,
        TypeEvaluation $typeDevoir,
        TypeEvaluation $typeCompo,
        ?TypeEvaluation $typeControle,
        array $inscByClass,
        \Illuminate\Support\Collection $teachers,
        int $validateurId
    ): void {
        foreach ($classes as $classe) {
            $inscriptions = $inscByClass[$classe->id] ?? collect();
            if ($inscriptions->isEmpty()) {
                continue;
            }

            $isPrimaire = $classe->niveau->cycle_id === $primCycleId;
            $matieres   = $this->getMatieresPourClasse($classe, $matPrimaire, $matSecondaire, $isPrimaire, $anneeId);

            // Pre-assign each student a performance level [0.30 .. 1.00]
            $eleveIds   = $inscriptions->pluck('eleve_id')->toArray();
            $perf       = [];
            foreach ($eleveIds as $k => $eid) {
                // 20% fort (0.80-1.00), 60% moyen (0.50-0.78), 20% faible (0.28-0.50)
                $r = $k % 10;
                if ($r < 2) {
                    $perf[$eid] = 0.80 + (rand(0, 20) / 100);
                } elseif ($r < 8) {
                    $perf[$eid] = 0.50 + (rand(0, 28) / 100);
                } else {
                    $perf[$eid] = 0.28 + (rand(0, 22) / 100);
                }
            }

            // Create evals for T1 (valide) and T2 (soumis)
            foreach (['t1' => $t1, 't2' => $t2] as $key => $periode) {
                if (! $periode) {
                    continue;
                }

                $statutEval  = $key === 't1' ? 'valide' : 'soumis';
                $dateBase    = Carbon::parse($periode->date_debut);
                $creatorId   = $teachers->first()?->id ?? $validateurId;

                foreach ($matieres as $matiere) {
                    // 2 Devoirs + 1 Composition per period (T1), 2 Devoirs for T2
                    $evalSpecs = ($key === 't1')
                        ? [[$typeDevoir, 20, 10], [$typeDevoir, 20, 30], [$typeCompo, 20, 45]]
                        : [[$typeDevoir, 20, 10], [$typeDevoir, 20, 30]];

                    foreach ($evalSpecs as $idx => [$typeEval, $bareme, $daysOffset]) {
                        $eval = Evaluation::firstOrCreate(
                            [
                                'classe_id'          => $classe->id,
                                'matiere_id'         => $matiere->id,
                                'periode_id'         => $periode->id,
                                'type_evaluation_id' => $typeEval->id,
                                'libelle'            => $typeEval->libelle . ' ' . ($idx + 1) . ' – ' . $matiere->libelle,
                            ],
                            [
                                'date_eval'          => $dateBase->copy()->addDays($daysOffset)->toDateString(),
                                'bareme'             => $bareme,
                                'statut'             => $statutEval,
                                'user_createur_id'   => $creatorId,
                                'user_validateur_id' => $key === 't1' ? $validateurId : null,
                                'date_validation'    => $key === 't1' ? now()->toDateTimeString() : null,
                            ]
                        );

                        // Bulk-insert notes
                        $notesData = [];
                        $now = now()->toDateTimeString();
                        foreach ($eleveIds as $eleveId) {
                            $niveau = $perf[$eleveId];
                            // Add noise: ±3 points on /20
                            $valeur = round(
                                min($bareme, max(0, $niveau * $bareme + (rand(-30, 30) / 10))),
                                2
                            );
                            // 3% chance of absence
                            $codeAbsence = (rand(1, 100) <= 3) ? 'ABS' : null;

                            $notesData[] = [
                                'evaluation_id' => $eval->id,
                                'eleve_id'      => $eleveId,
                                'valeur'        => $codeAbsence ? null : $valeur,
                                'code_absence'  => $codeAbsence,
                                'appreciation'  => $codeAbsence ? null : $this->appreciation($valeur, $bareme),
                                'est_rattrapage'=> false,
                                'created_at'    => $now,
                                'updated_at'    => $now,
                            ];
                        }

                        foreach (array_chunk($notesData, 200) as $chunk) {
                            DB::table('notes')->insertOrIgnore($chunk);
                        }
                    }
                }
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  9. BULLETINS T1
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBulletins(
        int $anneeId,
        \Illuminate\Support\Collection $classes,
        Periode $t1,
        array $inscByClass,
        int $validateurId
    ): void {
        foreach ($classes as $classe) {
            $inscriptions = $inscByClass[$classe->id] ?? collect();
            if ($inscriptions->isEmpty()) {
                continue;
            }

            // Load all evaluations for this class in T1 (only validated)
            $evaluations = Evaluation::where('classe_id', $classe->id)
                ->where('periode_id', $t1->id)
                ->whereIn('statut', ['valide', 'verrouille'])
                ->with('typeEvaluation')
                ->get();

            if ($evaluations->isEmpty()) {
                continue;
            }

            // Load all coefficients for the class niveau
            $coefficients = CoefficientMatiere::where('annee_scolaire_id', $anneeId)
                ->where(function ($q) use ($classe) {
                    $q->where('classe_id', $classe->id)
                      ->orWhere('niveau_id', $classe->niveau_id);
                })
                ->get()
                ->keyBy('matiere_id');

            // All notes for the class in T1
            $evalIds = $evaluations->pluck('id');
            $allNotes = Note::whereIn('evaluation_id', $evalIds)
                ->get()
                ->groupBy(fn ($n) => $n->evaluation_id . '_' . $n->eleve_id);

            $effectif = $inscriptions->count();
            $moyennes = [];

            foreach ($inscriptions as $insc) {
                $eleveId       = $insc->eleve_id;
                $sommePonderee = 0;
                $sommeCoeffs   = 0;

                foreach ($coefficients as $matiereId => $coeff) {
                    $matEvals = $evaluations->where('matiere_id', $matiereId);
                    if ($matEvals->isEmpty()) {
                        continue;
                    }

                    $sommePoids = 0;
                    $sommeNotes = 0;

                    foreach ($matEvals as $eval) {
                        $key  = $eval->id . '_' . $eleveId;
                        $note = $allNotes->get($key)?->first();
                        $poids = (float) $eval->typeEvaluation->poids;

                        if ($note === null || $note->code_absence === 'ABS') {
                            $sommePoids += $poids;
                        } elseif (in_array($note->code_absence, ['EXC', 'NE'])) {
                            // neutralisé
                        } else {
                            $noteNorm    = ((float) $note->valeur / (float) $eval->bareme) * 20;
                            $sommeNotes += $noteNorm * $poids;
                            $sommePoids += $poids;
                        }
                    }

                    if ($sommePoids > 0) {
                        $moyMatiere     = $sommeNotes / $sommePoids;
                        $sommePonderee += $moyMatiere * (float) $coeff->coefficient;
                        $sommeCoeffs   += (float) $coeff->coefficient;
                    }
                }

                $moyennes[$eleveId] = $sommeCoeffs > 0 ? round($sommePonderee / $sommeCoeffs, 2) : null;
            }

            // Calculate stats and ranks
            $valid  = collect($moyennes)->filter(fn ($m) => $m !== null);
            $moyMin = $valid->isNotEmpty() ? $valid->min() : null;
            $moyMax = $valid->isNotEmpty() ? $valid->max() : null;
            $moyMoy = $valid->isNotEmpty() ? round($valid->avg(), 2) : null;

            arsort($moyennes);
            $pos = 0;
            $prevMoy = PHP_INT_MAX;
            $prevRang = 1;
            $ranks = [];

            foreach ($moyennes as $eleveId => $moy) {
                $pos++;
                if ($moy === null) {
                    $ranks[$eleveId] = null;
                    continue;
                }
                if ((float) $moy === (float) $prevMoy) {
                    $ranks[$eleveId] = $prevRang;
                } else {
                    $ranks[$eleveId] = $pos;
                    $prevRang        = $pos;
                    $prevMoy         = $moy;
                }
            }

            // Store bulletins
            foreach ($inscriptions as $insc) {
                $eleveId = $insc->eleve_id;
                $moy     = $moyennes[$eleveId] ?? null;
                $rang    = $ranks[$eleveId] ?? null;

                $apprec = match (true) {
                    $moy === null      => null,
                    $moy >= 16         => 'Excellent! Félicitations.',
                    $moy >= 14         => 'Très bien! Continuez.',
                    $moy >= 12         => 'Bien. Des efforts à maintenir.',
                    $moy >= 10         => 'Assez bien. Peut mieux faire.',
                    $moy >= 8          => 'Passable. Efforts requis.',
                    default            => 'Insuffisant. Doit travailler davantage.',
                };

                Bulletin::firstOrCreate(
                    [
                        'eleve_id'          => $eleveId,
                        'annee_scolaire_id' => $anneeId,
                        'periode_id'        => $t1->id,
                        'type'              => 'periodique',
                    ],
                    [
                        'classe_id'            => $classe->id,
                        'moyenne_generale'     => $moy,
                        'rang_general'         => $rang,
                        'effectif_classe'      => $effectif,
                        'moyenne_classe_min'   => $moyMin,
                        'moyenne_classe_max'   => $moyMax,
                        'moyenne_classe_moy'   => $moyMoy,
                        'appreciation_generale'=> $apprec,
                        'statut'               => 'valide',
                        'user_validateur_id'   => $validateurId,
                        'date_generation'      => now(),
                    ]
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  10. FACTURES + PAIEMENTS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedFactures(
        Etablissement $etab, AnneeScolaire $annee,
        array $inscByClass, User $comptable,
        array $fraisRefs
    ): void {
        $fraisInscr = $fraisRefs['INSCR'] ?? null;
        $fraisScol  = $fraisRefs['SCOL']  ?? null;

        if (! $fraisInscr || ! $fraisScol) {
            return;
        }

        $allInscriptions = collect();
        foreach ($inscByClass as $inscs) {
            $allInscriptions = $allInscriptions->merge($inscs);
        }

        $pos = 0;
        foreach ($allInscriptions as $insc) {
            $pos++;
            $eleve  = Eleve::find($insc->eleve_id);
            if (! $eleve) {
                continue;
            }

            // Get tarification amounts for this inscription's niveau
            $niveauId = Classe::find($insc->classe_id)?->niveau_id;
            $getMontant = function (Frais $frais, int $niveauId) use ($annee): float {
                $tarif = TarificationFrais::where('frais_id', $frais->id)
                    ->where('annee_scolaire_id', $annee->id)
                    ->where('niveau_id', $niveauId)
                    ->first();
                return (float) ($tarif?->montant ?? $frais->montant_defaut);
            };

            $montantInscr = $getMontant($fraisInscr, $niveauId);
            $montantScol  = $getMontant($fraisScol, $niveauId);

            // Facture INSCRIPTION
            $refInscr = sprintf('FAC-%s-INS-%04d', substr($annee->code, -4), $this->factureSeq++);
            $paidInscr = (rand(1, 100) <= 92); // 92% pay inscription

            $facInscr = Facture::firstOrCreate(
                ['reference' => $refInscr],
                [
                    'eleve_id'         => $eleve->id,
                    'inscription_id'   => $insc->id,
                    'annee_scolaire_id'=> $annee->id,
                    'date_emission'    => $insc->date_inscription,
                    'date_echeance'    => Carbon::parse($insc->date_inscription)->addDays(30)->toDateString(),
                    'montant_total'    => $montantInscr,
                    'montant_remise'   => 0,
                    'montant_du'       => $paidInscr ? 0 : $montantInscr,
                    'montant_paye'     => $paidInscr ? $montantInscr : 0,
                    'statut'           => $paidInscr ? 'payee' : 'emise',
                    'user_id'          => $comptable->id,
                ]
            );

            if ($paidInscr) {
                $recu = sprintf('RC-%s-%05d', substr($annee->code, -4), $this->recuSeq++);
                Paiement::firstOrCreate(
                    ['numero_recu' => $recu],
                    [
                        'facture_id'         => $facInscr->id,
                        'date_paiement'      => $insc->date_inscription,
                        'montant'            => $montantInscr,
                        'mode'               => $this->randomMode(),
                        'statut'             => 'valide',
                        'user_encaisseur_id' => $comptable->id,
                    ]
                );
            }

            // Facture SCOLARITÉ – 3 tiers: 65% payée, 22% partielle, 13% non payée
            $rand    = rand(1, 100);
            $paid    = ($rand <= 65) ? $montantScol : (($rand <= 87) ? round($montantScol * 0.5, 0) : 0);
            $remise  = ($pos % 15 === 0) ? round($montantScol * 0.1, 0) : 0; // 1 in 15 gets a 10% remise
            $du      = $montantScol - $remise - $paid;
            $statut  = $paid >= ($montantScol - $remise) ? 'payee' : ($paid > 0 ? 'partielle' : 'emise');

            $refScol = sprintf('FAC-%s-SCO-%04d', substr($annee->code, -4), $this->factureSeq++);
            $emissionDate = now()->subDays(rand(60, 120))->toDateString();

            $facScol = Facture::firstOrCreate(
                ['reference' => $refScol],
                [
                    'eleve_id'         => $eleve->id,
                    'inscription_id'   => $insc->id,
                    'annee_scolaire_id'=> $annee->id,
                    'date_emission'    => $emissionDate,
                    'date_echeance'    => now()->addDays(30)->toDateString(),
                    'montant_total'    => $montantScol,
                    'montant_remise'   => $remise,
                    'montant_du'       => max(0, $du),
                    'montant_paye'     => $paid,
                    'statut'           => $statut,
                    'user_id'          => $comptable->id,
                ]
            );

            if ($paid > 0) {
                $recu = sprintf('RC-%s-%05d', substr($annee->code, -4), $this->recuSeq++);
                Paiement::firstOrCreate(
                    ['numero_recu' => $recu],
                    [
                        'facture_id'         => $facScol->id,
                        'date_paiement'      => now()->subDays(rand(5, 60))->toDateString(),
                        'montant'            => $paid,
                        'mode'               => $this->randomMode(),
                        'statut'             => 'valide',
                        'user_encaisseur_id' => $comptable->id,
                    ]
                );
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  11. CAISSE
    // ─────────────────────────────────────────────────────────────────────────

    private function seedCaisses(Etablissement $etab, AnneeScolaire $annee, User $comptable): void
    {
        // Create 10 past working-day sessions
        $created = 0;
        $day = now()->subDays(1);

        while ($created < 10) {
            if ($day->isWeekend()) {
                $day->subDay();
                continue;
            }

            $paiementsSum = Paiement::whereDate('date_paiement', $day->toDateString())
                ->where('statut', 'valide')->sum('montant');

            $ouverture = rand(0, 5000);
            $fermeture = $ouverture + $paiementsSum;

            Caisse::firstOrCreate(
                ['etablissement_id' => $etab->id, 'date_ouverture' => $day->toDateString()],
                [
                    'annee_scolaire_id' => $annee->id,
                    'montant_ouverture' => $ouverture,
                    'date_fermeture'    => $day->toDateString(),
                    'montant_fermeture' => $fermeture,
                    'statut'            => 'fermee',
                    'notes'             => 'Session du ' . $day->format('d/m/Y'),
                    'user_ouvreur_id'   => $comptable->id,
                    'user_fermeur_id'   => $comptable->id,
                ]
            );

            $day->subDay();
            $created++;
        }

        // Today's open session
        Caisse::firstOrCreate(
            ['etablissement_id' => $etab->id, 'date_ouverture' => now()->toDateString()],
            [
                'annee_scolaire_id' => $annee->id,
                'montant_ouverture' => 0,
                'statut'            => 'ouverte',
                'notes'             => 'Caisse du jour',
                'user_ouvreur_id'   => $comptable->id,
            ]
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  12. ABSENCES + INCIDENTS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedAbsencesEtIncidents(
        Etablissement $etab, AnneeScolaire $annee,
        \Illuminate\Support\Collection $classes,
        array $inscByClass,
        User $saisi
    ): void {
        $now = now()->toDateTimeString();

        foreach ($inscByClass as $classeId => $inscriptions) {
            $classe = $classes->first(fn ($c) => $c->id === $classeId);
            if (! $classe) {
                continue;
            }

            foreach ($inscriptions as $i => $insc) {
                // ~40% of students have 1-4 absences
                if (rand(1, 100) > 40) {
                    continue;
                }

                $nbAbsences = rand(1, 4);
                for ($a = 0; $a < $nbAbsences; $a++) {
                    $date = now()->subDays(rand(1, 90));
                    if ($date->isWeekend()) {
                        $date->addDay();
                    }

                    DB::table('absences')->insertOrIgnore([
                        'eleve_id'          => $insc->eleve_id,
                        'classe_id'         => $classeId,
                        'annee_scolaire_id' => $annee->id,
                        'date_absence'      => $date->toDateString(),
                        'type'              => rand(1, 3) === 1 ? 'retard' : 'absence',
                        'motif'             => rand(1, 2) === 1 ? 'Maladie' : null,
                        'justifiee'         => rand(1, 100) <= 35,
                        'user_saisie_id'    => $saisi->id,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }
            }

            // 5% of students in class have a disciplinary incident
            foreach ($inscriptions->random(max(1, (int) ceil($inscriptions->count() * 0.05))) as $insc) {
                DB::table('incidents_disciplinaires')->insert([
                    'eleve_id'       => $insc->eleve_id,
                    'classe_id'      => $classeId,
                    'date_incident'  => now()->subDays(rand(1, 60))->toDateString(),
                    'description'    => $this->randomIncident(),
                    'gravite'        => ['faible','moyen','grave'][rand(0, 2)],
                    'mesure'         => $this->randomMesure(),
                    'parent_notifie' => rand(1, 2) === 1,
                    'user_saisie_id' => $saisi->id,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  13. NOTIFICATIONS + AUDIT LOGS
    // ─────────────────────────────────────────────────────────────────────────

    private function seedNotifications(
        Etablissement $etab, array $inscByClass,
        User $comptable, User $admin, User $direction
    ): void {
        $recipients = [$admin->id, $direction->id, $comptable->id];
        $msgs = [
            ['Nouveau paiement reçu',      'Un paiement de 480 000 XAF a été encaissé.',    'inapp', 'sent'],
            ['Facture en retard',           '12 factures sont en retard de paiement.',       'inapp', 'sent'],
            ['Bulletins T1 disponibles',    'Les bulletins du Trimestre 1 ont été générés.', 'inapp', 'sent'],
            ['Absence signalée',            '3 élèves absents aujourd\'hui en 6e A.',        'inapp', 'queued'],
            ['Évaluation à valider',        '5 évaluations soumises attendent validation.', 'inapp', 'queued'],
            ['Rapport financier disponible','Le rapport mensuel de février est prêt.',       'inapp', 'sent'],
            ['Incident disciplinaire',      'Un incident a été signalé en 3e A.',            'inapp', 'queued'],
        ];

        $now = now()->toDateTimeString();
        foreach ($recipients as $userId) {
            foreach ($msgs as $i => $msg) {
                SchoolNotif::create([
                    'user_dest_id' => $userId,
                    'canal'        => $msg[2],
                    'titre'        => $msg[0],
                    'message'      => $msg[1],
                    'statut'       => $msg[3],
                    'date_envoi'   => now()->subHours($i * 3)->toDateTimeString(),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        }
    }

    private function seedAuditLogs(
        Etablissement $etab, User $admin, User $comptable, User $direction
    ): void {
        $actions = [
            ['user_id' => $admin->id,      'action' => 'auth.login',               'objet_type' => 'User'],
            ['user_id' => $direction->id,  'action' => 'academic.bulletin.valider','objet_type' => 'Bulletin'],
            ['user_id' => $comptable->id,  'action' => 'finance.paiement.encaisser','objet_type'=>'Paiement'],
            ['user_id' => $comptable->id,  'action' => 'finance.facture.create',   'objet_type' => 'Facture'],
            ['user_id' => $direction->id,  'action' => 'academic.note.valider',    'objet_type' => 'Evaluation'],
            ['user_id' => $admin->id,      'action' => 'core.annee.activate',      'objet_type' => 'AnneeScolaire'],
        ];

        foreach ($actions as $i => $a) {
            AuditLog::create([
                'user_id'      => $a['user_id'],
                'action'       => $a['action'],
                'objet_type'   => $a['objet_type'],
                'objet_id'     => 1,
                'ip'           => '127.0.0.' . ($i + 1),
                'date_action'  => now()->subHours($i * 6)->toDateTimeString(),
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /** Return the matières (with their coeff records) for a given class. */
    private function getMatieresPourClasse(
        Classe $classe,
        \Illuminate\Support\Collection $matPrimaire,
        \Illuminate\Support\Collection $matSecondaire,
        bool $isPrimaire,
        int $anneeId
    ): \Illuminate\Support\Collection {
        $coeffs = CoefficientMatiere::where('annee_scolaire_id', $anneeId)
            ->where(function ($q) use ($classe) {
                $q->where('niveau_id', $classe->niveau_id)
                  ->orWhere('classe_id', $classe->id);
            })
            ->with('matiere')
            ->get();

        return $coeffs->map(fn ($c) => $c->matiere)->filter()->unique('id');
    }

    private function appreciation(float $valeur, float $bareme = 20): string
    {
        $pct = $bareme > 0 ? $valeur / $bareme : 0;
        $pool = match (true) {
            $pct >= 0.75 => self::APPRECIATIONS['high'],
            $pct >= 0.50 => self::APPRECIATIONS['mid'],
            default      => self::APPRECIATIONS['low'],
        };

        return $pool[array_rand($pool)];
    }

    private function randomMode(): string
    {
        return ['cash','cash','cash','mobile_money','mobile_money','virement'][rand(0, 5)];
    }

    private function randomVille(): string
    {
        return ['Kinshasa','Lubumbashi','Goma','Mbuji-Mayi','Kananga','Kisangani'][rand(0, 5)];
    }

    private function randomQuartier(): string
    {
        return ['Gombe','Lingwala','Barumbu','Ngiri-Ngiri','Kintambo','Ndjili','Kasa-Vubu',
                'Lemba','Makala','Ngaliema','Selembao','Masina'][rand(0, 11)];
    }

    private function randomProfession(): string
    {
        return ['Enseignant(e)','Médecin','Infirmier(e)','Commerçant(e)','Ingénieur(e)',
                'Comptable','Juriste','Fonctionnaire','Technicien(ne)','Entrepreneur(e)',
                'Pharmacien(ne)','Militaire','Pasteur/Pasteure','Mécanicien(ne)'][rand(0, 13)];
    }

    private function randomIncident(): string
    {
        return ['Comportement irrespectueux envers un enseignant.',
                'Bagarre avec un autre élève dans la cour.',
                'Utilisation de téléphone portable en classe.',
                'Absence non justifiée répétée.',
                'Dégradation du matériel scolaire.'][rand(0, 4)];
    }

    private function randomMesure(): string
    {
        return ['Avertissement oral','Avertissement écrit','Convocation des parents',
                'Retenue','Suspension d\'un jour'][rand(0, 4)];
    }
}
