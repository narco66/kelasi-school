<?php

namespace Database\Seeders;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\Periode;
use App\Domains\Academic\Models\TypeEvaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Finance\Models\Facture;
use App\Domains\Finance\Models\Frais;
use App\Domains\Finance\Models\Paiement;
use App\Domains\Finance\Models\TarificationFrais;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Enseignant;
use App\Domains\People\Models\Inscription;
use App\Domains\People\Models\ParentEleve;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Orchestrateur du jeu de données "grandeur nature".
 *
 * Lance dans l'ordre :
 *   1. DemoPortailAccountsSeeder  – 3 comptes démo spécifiques
 *   2. Volume supplémentaire       – élèves, enseignants, parents jusqu'aux
 *                                    seuils configurés ci-dessous
 *
 * IDEMPOTENT – peut être relancé sans créer de doublons.
 * Guard : si les comptes démo existent déjà ET que le volume est atteint, skip.
 */
class DemoScaleSeeder extends Seeder
{
    // ── Seuils cibles ────────────────────────────────────────────────────────
    private const TARGET_ELEVES      = 300;
    private const TARGET_ENSEIGNANTS = 25;

    // ── Banques de noms ──────────────────────────────────────────────────────
    private const FAMILLES = [
        'Kasongo','Mbuyi','Mukeba','Muteba','Kabila','Kasumba','Mwamba','Kalonda',
        'Kitenge','Kabongo','Ilunga','Numbi','Tshimanga','Mutombo','Mbala','Kanda',
        'Kamwanga','Nzuzi','Buakasa','Tshilumba','Banza','Yumba','Mupala','Kafuti',
        'Lufuma','Kibinda','Kongolo','Nkutu','Lubamba','Mpiana','Mutanda','Kanyinda',
        'Kalenga','Kibwe','Musanga','Balume','Kabuya','Kalonji','Lukusa','Masengo',
        'Ntumba','Lumbala','Bwanga','Mpungu','Kabamba','Maloba','Banza','Ngoy',
        'Mulumba','Kakese','Bitondo','Kimwemwe','Nkemba','Kibonge','Mulamba','Tshibanda',
        'Kazadi','Bakajika','Kayumba','Tshilobo',
    ];

    private const PRENOMS_M = [
        'Jean','Pierre','Paul','Emmanuel','David','Michel','François','Patrick',
        'Lucien','André','Robert','Marcel','Laurent','Antoine','Mathieu','Nicolas',
        'Victor','Henri','Samuel','Daniel','Benjamin','Joseph','Isaac','Simon',
        'Thomas','Émile','Serge','Cédric','Alain','Gilles','Raphaël','Clément',
        'Jérémie','Nathan','Élie','Barnabé','Christophe','Théodore','Xavier','Rémi',
    ];

    private const PRENOMS_F = [
        'Marie','Jeanne','Sophie','Claire','Yvette','Martine','Berthe','Chantal',
        'Virginie','Denise','Alphonsine','Brigitte','Christine','Catherine','Isabelle',
        'Julie','Nicole','Sylvie','Monique','Véronique','Patricia','Françoise',
        'Nathalie','Sandrine','Caroline','Hélène','Stéphanie','Amélie','Rebecca','Esther',
        'Flore','Grâce','Espérance','Joséphine','Lydie','Miriam','Ruth','Salomé',
        'Tania','Valérie',
    ];

    private const SPECIALITES = [
        'Mathématiques','Français','Histoire-Géographie','Sciences','Anglais',
        'Physique-Chimie','SVT','EPS','Arts plastiques','Philosophie',
        'Informatique','Économie','Comptabilité','Religion','Latin',
    ];

    private const VILLES = [
        'Kinshasa','Lubumbashi','Goma','Mbuji-Mayi','Kananga','Kisangani',
        'Bukavu','Matadi','Kolwezi','Likasi',
    ];

    private const QUARTIERS = [
        'Gombe','Lingwala','Barumbu','Ngiri-Ngiri','Kintambo','Ndjili',
        'Kasa-Vubu','Lemba','Makala','Ngaliema','Selembao','Masina',
        'Bumbu','Kimbanseke','Mont-Ngafula','Nsele','Kisenso','Maluku',
    ];

    private int $seq = 9000; // Démarre après les séquences de DemoDataSeeder

    // ─────────────────────────────────────────────────────────────────────────
    //  ENTRY POINT
    // ─────────────────────────────────────────────────────────────────────────

    public function run(): void
    {
        set_time_limit(900);

        $etab  = Etablissement::firstOrFail();
        $annee = AnneeScolaire::where('etablissement_id', $etab->id)
            ->where('statut', 'active')->firstOrFail();
        $admin = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();

        // ── 1. Comptes démo portails (toujours) ──────────────────────────────
        $this->command?->info('DemoScaleSeeder – Étape 1/3 : Comptes démo portails...');
        $this->call(DemoPortailAccountsSeeder::class);

        // ── 2. Enseignants supplémentaires ────────────────────────────────────
        $currentTeachers = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'enseignant'))
            ->count();

        $toAddTeachers = max(0, self::TARGET_ENSEIGNANTS - $currentTeachers);
        $this->command?->info("DemoScaleSeeder – Étape 2/3 : Enseignants ({$currentTeachers} → cible " . self::TARGET_ENSEIGNANTS . ", +{$toAddTeachers})...");

        if ($toAddTeachers > 0) {
            $this->scaleTeachers($etab, $toAddTeachers);
        }

        // ── 3. Élèves supplémentaires ─────────────────────────────────────────
        $currentEleves = Eleve::where('etablissement_id', $etab->id)->count();
        $toAddEleves   = max(0, self::TARGET_ELEVES - $currentEleves);

        $this->command?->info("DemoScaleSeeder – Étape 3/3 : Élèves ({$currentEleves} → cible " . self::TARGET_ELEVES . ", +{$toAddEleves})...");

        if ($toAddEleves > 0) {
            $this->scaleStudents($etab, $annee, $admin, $toAddEleves);
        }

        // ── Résumé ────────────────────────────────────────────────────────────
        $this->command?->newLine();
        $this->command?->info('══════════════════════════════════════════════════════');
        $this->command?->info('  DemoScaleSeeder — Terminé');
        $this->command?->info(sprintf('  %-20s : %d', 'Élèves total', Eleve::where('etablissement_id', $etab->id)->count()));
        $this->command?->info(sprintf('  %-20s : %d', 'Enseignants total', User::where('etablissement_id', $etab->id)->whereHas('roles', fn ($q) => $q->where('name', 'enseignant'))->count()));
        $this->command?->info(sprintf('  %-20s : %d', 'Évaluations', Evaluation::count()));
        $this->command?->info(sprintf('  %-20s : %d', 'Notes', Note::count()));
        $this->command?->info(sprintf('  %-20s : %d', 'Bulletins', Bulletin::count()));
        $this->command?->info(sprintf('  %-20s : %d', 'Factures', Facture::count()));
        $this->command?->info('══════════════════════════════════════════════════════');
        $this->command?->newLine();
        $this->command?->line('  Comptes démo portails :');
        $this->command?->line('  · eleve.demo@school.test      / Password123!');
        $this->command?->line('  · parent.demo@school.test     / Password123!');
        $this->command?->line('  · enseignant.demo@school.test / Password123!');
        $this->command?->newLine();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SCALE TEACHERS
    // ─────────────────────────────────────────────────────────────────────────

    private function scaleTeachers(Etablissement $etab, int $count): void
    {
        $famN  = count(self::FAMILLES);
        $pMN   = count(self::PRENOMS_M);
        $specN = count(self::SPECIALITES);

        for ($i = 0; $i < $count; $i++) {
            $this->seq++;
            $nom    = self::FAMILLES[$this->seq % $famN];
            $prenom = self::PRENOMS_M[$this->seq % $pMN];
            $spec   = self::SPECIALITES[$this->seq % $specN];
            $email  = 'prof.' . strtolower($prenom[0] . '.' . $this->slugify($nom)) . '.' . $this->seq . '@kelasi.school';

            $user = User::firstOrCreate(
                ['etablissement_id' => $etab->id, 'email' => $email],
                [
                    'nom'      => $nom,
                    'prenom'   => $prenom,
                    'password' => Hash::make('password'),
                    'statut'   => 'actif',
                ]
            );
            $user->syncRoles(['enseignant']);

            Enseignant::firstOrCreate(
                ['user_id' => $user->id, 'etablissement_id' => $etab->id],
                [
                    'specialite'         => $spec,
                    'type_contrat'       => ['CDI', 'CDD', 'vacation'][rand(0, 2)],
                    'charge_horaire_max' => rand(18, 26),
                    'date_embauche'      => now()->subYears(rand(1, 10))->subDays(rand(0, 365))->toDateString(),
                ]
            );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SCALE STUDENTS
    // ─────────────────────────────────────────────────────────────────────────

    private function scaleStudents(
        Etablissement $etab,
        AnneeScolaire $annee,
        User $admin,
        int $toAdd
    ): void {
        // Récupérer toutes les classes avec leur niveau
        $classes = Classe::where('etablissement_id', $etab->id)
            ->where('annee_scolaire_id', $annee->id)
            ->with('niveau')
            ->get();

        if ($classes->isEmpty()) {
            $this->command?->warn('    Aucune classe trouvée — élèves skippés.');
            return;
        }

        $t1      = Periode::where('annee_scolaire_id', $annee->id)->orderBy('rang')->first();
        $frais   = $this->getFrais($etab);
        $adminId = $admin->id;

        $famN = count(self::FAMILLES);
        $pMN  = count(self::PRENOMS_M);
        $pFN  = count(self::PRENOMS_F);

        $added   = 0;
        $batchNotes = [];
        $now     = now()->toDateTimeString();

        // Répartir uniformément dans les classes (rotation manuelle)
        $classeList = $classes->values()->all();
        $classeCount = count($classeList);
        $classeIdx   = 0;

        while ($added < $toAdd) {
            $this->seq++;
            $classe = $classeList[$classeIdx % $classeCount];
            $classeIdx++;

            $sexe    = ($this->seq % 2 === 0) ? 'M' : 'F';
            $nom     = self::FAMILLES[$this->seq % $famN];
            $prenom  = $sexe === 'M'
                ? self::PRENOMS_M[$this->seq % $pMN]
                : self::PRENOMS_F[$this->seq % $pFN];

            $anneeCode = substr($annee->code, -4);
            $matricule = sprintf('SCL-%s-%04d', $anneeCode, $this->seq);

            // Skip si matricule déjà pris (idempotent)
            if (Eleve::where('matricule', $matricule)->exists()) {
                $added++;
                continue;
            }

            // Age en fonction du niveau
            $niveau    = $classe->niveau;
            $ordre     = $niveau?->ordre ?? 6;
            $ageBase   = 6 + $ordre;
            $birthYear = now()->year - $ageBase - rand(0, 2);
            $birthDate = sprintf('%d-%02d-%02d', $birthYear, rand(1, 12), rand(1, 28));

            $eleve = Eleve::create([
                'etablissement_id' => $etab->id,
                'matricule'        => $matricule,
                'nom'              => $nom,
                'prenom'           => $prenom,
                'sexe'             => $sexe,
                'date_naissance'   => $birthDate,
                'lieu_naissance'   => self::VILLES[rand(0, count(self::VILLES) - 1)],
                'adresse'          => 'Q/' . self::QUARTIERS[rand(0, count(self::QUARTIERS) - 1)] . ', Kinshasa',
                'statut'           => 'inscrit',
            ]);

            // Inscription
            $inscription = Inscription::firstOrCreate(
                ['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id],
                [
                    'date_inscription' => $annee->date_debut,
                    'statut'           => 'active',
                    'numero_ordre'     => $this->seq,
                    'user_id'          => $adminId,
                ]
            );

            // Parent
            $parentNom    = self::FAMILLES[($this->seq + 7) % $famN];
            $parentPrenom = self::PRENOMS_M[($this->seq + 3) % $pMN];
            $parentEmail  = 'parent.' . strtolower($this->slugify($parentNom)) . '.' . $this->seq . '@kelasi.school';

            $parentUser = User::firstOrCreate(
                ['etablissement_id' => $etab->id, 'email' => $parentEmail],
                [
                    'nom'      => $parentNom,
                    'prenom'   => $parentPrenom,
                    'password' => Hash::make('password'),
                    'statut'   => 'actif',
                ]
            );
            $parentUser->syncRoles(['parent']);

            $parentEleve = ParentEleve::firstOrCreate(
                ['etablissement_id' => $etab->id, 'user_id' => $parentUser->id],
                [
                    'nom'        => $parentNom,
                    'prenom'     => $parentPrenom,
                    'telephone'  => '+243 8' . rand(1, 9) . ' ' . rand(100, 999) . ' ' . rand(1000, 9999),
                    'profession' => $this->randomProfession(),
                ]
            );

            if (! $parentEleve->eleves()->where('eleve_id', $eleve->id)->exists()) {
                $parentEleve->eleves()->attach($eleve->id, [
                    'lien'          => 'père',
                    'est_principal' => true,
                    'peut_consulter'=> true,
                ]);
            }

            // Notes (batch pour perf)
            $evalIds = Evaluation::where('classe_id', $classe->id)
                ->whereNotIn('statut', ['brouillon'])
                ->pluck('id');

            $perfLevel = match (true) {
                $this->seq % 5 === 0 => rand(80, 98) / 100,  // 20% fort
                $this->seq % 5 <= 2  => rand(50, 79) / 100,  // 60% moyen
                default              => rand(28, 49) / 100,  // 20% faible
            };

            foreach ($evalIds as $evalId) {
                $eval    = Evaluation::find($evalId);
                $bareme  = (float) ($eval?->bareme ?? 20);
                $variance = max(0.05, min(1.0, $perfLevel + (rand(-10, 10) / 100)));
                $valeur  = round($variance * $bareme, 1);

                $batchNotes[] = [
                    'evaluation_id'  => $evalId,
                    'eleve_id'       => $eleve->id,
                    'valeur'         => $valeur,
                    'code_absence'   => null,
                    'appreciation'   => null,
                    'est_rattrapage' => false,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];
            }

            // Flush notes par batch de 500
            if (count($batchNotes) >= 500) {
                DB::table('notes')->insertOrIgnore($batchNotes);
                $batchNotes = [];
            }

            // Facture scolarité (simplifié)
            $this->createFactureSimple($eleve, $inscription, $annee, $frais, $admin, $classe);

            // Absences (40% des élèves)
            if (rand(1, 100) <= 40) {
                $nbAbs = rand(1, 3);
                for ($a = 0; $a < $nbAbs; $a++) {
                    $date = now()->subDays(rand(1, 80));
                    if ($date->isWeekend()) {
                        $date->addDay();
                    }
                    DB::table('absences')->insertOrIgnore([
                        'eleve_id'          => $eleve->id,
                        'classe_id'         => $classe->id,
                        'annee_scolaire_id' => $annee->id,
                        'date_absence'      => $date->toDateString(),
                        'type'              => rand(1, 3) === 1 ? 'retard' : 'absence',
                        'motif'             => rand(1, 2) === 1 ? 'Maladie' : null,
                        'justifiee'         => rand(1, 100) <= 35,
                        'user_saisie_id'    => $adminId,
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }
            }

            $added++;

            // Progress report
            if ($added % 50 === 0) {
                $this->command?->info("    → {$added}/{$toAdd} élèves ajoutés...");
            }
        }

        // Flush notes restantes
        if (! empty($batchNotes)) {
            DB::table('notes')->insertOrIgnore($batchNotes);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function getFrais(Etablissement $etab): array
    {
        return Frais::where('etablissement_id', $etab->id)
            ->whereIn('code', ['INSCR', 'SCOL'])
            ->get()
            ->keyBy('code')
            ->all();
    }

    private function createFactureSimple(
        Eleve $eleve,
        Inscription $inscription,
        AnneeScolaire $annee,
        array $frais,
        User $comptable,
        Classe $classe
    ): void {
        $fraisScol = $frais['SCOL'] ?? null;
        if (! $fraisScol) {
            return;
        }

        $ref = sprintf('FAC-SCL-%s-%04d', substr($annee->code, -4), $this->seq);

        if (Facture::where('reference', $ref)->exists()) {
            return;
        }

        $tarif   = TarificationFrais::where('frais_id', $fraisScol->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('niveau_id', $classe->niveau_id)
            ->first();

        $montant = (float) ($tarif?->montant ?? $fraisScol->montant_defaut);
        $rand    = rand(1, 100);
        $paye    = match (true) {
            $rand <= 65 => $montant,
            $rand <= 87 => round($montant * 0.5, 0),
            default     => 0,
        };

        $statut = $paye >= $montant ? 'payee' : ($paye > 0 ? 'partielle' : 'emise');

        Facture::create([
            'eleve_id'          => $eleve->id,
            'inscription_id'    => $inscription->id,
            'annee_scolaire_id' => $annee->id,
            'reference'         => $ref,
            'date_emission'     => now()->subDays(rand(30, 90))->toDateString(),
            'date_echeance'     => now()->addDays(30)->toDateString(),
            'montant_total'     => $montant,
            'montant_remise'    => 0,
            'montant_du'        => max(0, $montant - $paye),
            'montant_paye'      => $paye,
            'statut'            => $statut,
            'user_id'           => $comptable->id,
        ]);
    }

    private function slugify(string $str): string
    {
        $str = strtolower($str);
        $str = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str) ?: $str;
        $str = preg_replace('/[^a-z0-9]+/', '', $str);
        return $str ?: 'x';
    }

    private function randomProfession(): string
    {
        return ['Enseignant(e)', 'Médecin', 'Infirmier(e)', 'Commerçant(e)', 'Ingénieur(e)',
                'Comptable', 'Juriste', 'Fonctionnaire', 'Technicien(ne)', 'Entrepreneur(e)',
                'Pharmacien(ne)', 'Militaire', 'Mécanicien(ne)', 'Architecte'][rand(0, 13)];
    }
}
