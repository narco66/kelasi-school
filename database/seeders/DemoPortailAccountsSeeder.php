<?php

namespace Database\Seeders;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Bulletin;
use App\Domains\Academic\Models\CoefficientMatiere;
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
use App\Domains\People\Models\Absence;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\Enseignant;
use App\Domains\People\Models\Inscription;
use App\Domains\People\Models\ParentEleve;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Crée les 3 comptes démo spécifiques pour tester les portails :
 *   - eleve.demo@school.test    / Password123!
 *   - parent.demo@school.test   / Password123!  (avec 2 enfants)
 *   - enseignant.demo@school.test / Password123! (avec 3 classes + évals brouillon)
 *
 * Ce seeder est IDEMPOTENT — peut être relancé sans créer de doublons.
 * Prérequis : EtablissementSeeder + DemoDataSeeder ont déjà tourné.
 */
class DemoPortailAccountsSeeder extends Seeder
{
    private const PASSWORD = 'Password123!';

    public function run(): void
    {
        $this->command?->info('DemoPortailAccountsSeeder – Comptes démo portails...');

        $etab  = Etablissement::firstOrFail();
        $annee = AnneeScolaire::where('etablissement_id', $etab->id)
            ->where('statut', 'active')->firstOrFail();
        $admin = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $direction = User::where('etablissement_id', $etab->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'direction'))->firstOrFail();

        $t1 = Periode::where('annee_scolaire_id', $annee->id)->orderBy('rang')->first();

        // ── 1. Portail Élève ──────────────────────────────────────────────────
        $this->command?->info('  1/3 – Compte élève demo...');
        $eleveUser = $this->seedEleveDemo($etab, $annee, $admin, $t1);

        // ── 2. Portail Parent ────────────────────────────────────────────────
        $this->command?->info('  2/3 – Compte parent demo (2 enfants)...');
        $this->seedParentDemo($etab, $annee, $admin, $t1);

        // ── 3. Portail Enseignant ────────────────────────────────────────────
        $this->command?->info('  3/3 – Compte enseignant demo (3 classes + évals brouillon)...');
        $this->seedEnseignantDemo($etab, $annee, $direction);

        $this->command?->info('  ✓ Comptes démo portails prêts.');
        $this->command?->line('');
        $this->command?->line('  Identifiants :');
        $this->command?->line('  · eleve.demo@school.test     / ' . self::PASSWORD);
        $this->command?->line('  · parent.demo@school.test    / ' . self::PASSWORD);
        $this->command?->line('  · enseignant.demo@school.test / ' . self::PASSWORD);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  1. ÉLÈVE DÉMO
    // ─────────────────────────────────────────────────────────────────────────

    private function seedEleveDemo(
        Etablissement $etab,
        AnneeScolaire $annee,
        User $admin,
        ?Periode $t1
    ): User {
        // Utilisateur
        $user = User::firstOrCreate(
            ['etablissement_id' => $etab->id, 'email' => 'eleve.demo@school.test'],
            [
                'nom'      => 'Demo',
                'prenom'   => 'Élève',
                'password' => Hash::make(self::PASSWORD),
                'statut'   => 'actif',
            ]
        );
        $user->syncRoles(['eleve']);

        // Profil élève
        $eleve = Eleve::firstOrCreate(
            ['etablissement_id' => $etab->id, 'matricule' => 'DEMO-ELEVE-001'],
            [
                'user_id'        => $user->id,
                'nom'            => 'Demo',
                'prenom'         => 'Élève',
                'sexe'           => 'M',
                'date_naissance' => '2011-03-15',
                'lieu_naissance' => 'Kinshasa',
                'adresse'        => 'Q/Gombe, Av. de la Paix, Kinshasa',
                'statut'         => 'inscrit',
            ]
        );

        // Inscription dans "6e A"
        $classe = Classe::where('etablissement_id', $etab->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('libelle', '6e A')
            ->first()
            ?? Classe::where('etablissement_id', $etab->id)
                ->where('annee_scolaire_id', $annee->id)
                ->first();

        if (! $classe) {
            return $user;
        }

        $inscription = Inscription::firstOrCreate(
            ['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id],
            [
                'date_inscription' => $annee->date_debut,
                'statut'           => 'active',
                'numero_ordre'     => 999,
                'user_id'          => $admin->id,
            ]
        );

        // Notes pour toutes les évaluations validées de la classe
        $this->seedNotesForEleve($eleve->id, $classe->id, $annee->id, 0.72);

        // Absences
        $this->seedAbsencesForEleve($eleve->id, $classe->id, $annee->id, $admin->id, 4);

        // Bulletin T1
        if ($t1) {
            $this->seedBulletinForEleve($eleve, $classe, $annee->id, $t1, $inscription, $admin);
        }

        // Factures
        $this->seedFactureForEleve($eleve, $inscription, $annee, $admin);

        return $user;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  2. PARENT DÉMO
    // ─────────────────────────────────────────────────────────────────────────

    private function seedParentDemo(
        Etablissement $etab,
        AnneeScolaire $annee,
        User $admin,
        ?Periode $t1
    ): void {
        // Utilisateur parent
        $userParent = User::firstOrCreate(
            ['etablissement_id' => $etab->id, 'email' => 'parent.demo@school.test'],
            [
                'nom'      => 'Demo',
                'prenom'   => 'Parent',
                'password' => Hash::make(self::PASSWORD),
                'statut'   => 'actif',
            ]
        );
        $userParent->syncRoles(['parent']);

        // Profil ParentEleve
        $parent = ParentEleve::firstOrCreate(
            ['etablissement_id' => $etab->id, 'user_id' => $userParent->id],
            [
                'nom'         => 'Demo',
                'prenom'      => 'Parent',
                'telephone'   => '+243 81 234 5678',
                'profession'  => 'Ingénieur',
                'adresse'     => 'Q/Gombe, Av. Colonel Ebeya, Kinshasa',
            ]
        );

        // Enfant 1 — en 6e A
        $classe6A = Classe::where('etablissement_id', $etab->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('libelle', '6e A')
            ->first()
            ?? Classe::where('etablissement_id', $etab->id)
                ->where('annee_scolaire_id', $annee->id)
                ->orderBy('id')->first();

        if ($classe6A) {
            $eleve1 = $this->seedEnfantPourParent(
                $etab, $annee, $admin, $parent, $classe6A,
                'DEMO-PARENT-E01', 'Kasongo', 'Pierre', 'M', '2011-05-20',
                'père', true, true, $t1, 0.68
            );
        }

        // Enfant 2 — en 5e A (si existe)
        $classe5A = Classe::where('etablissement_id', $etab->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('libelle', '5e A')
            ->first();

        if ($classe5A) {
            $eleve2 = $this->seedEnfantPourParent(
                $etab, $annee, $admin, $parent, $classe5A,
                'DEMO-PARENT-E02', 'Kasongo', 'Marie', 'F', '2012-08-10',
                'père', false, true, $t1, 0.81
            );
        }
    }

    private function seedEnfantPourParent(
        Etablissement $etab,
        AnneeScolaire $annee,
        User $admin,
        ParentEleve $parent,
        Classe $classe,
        string $matricule,
        string $nom,
        string $prenom,
        string $sexe,
        string $dateNaissance,
        string $lien,
        bool $estPrincipal,
        bool $peutConsulter,
        ?Periode $t1,
        float $perfLevel
    ): Eleve {
        $eleve = Eleve::firstOrCreate(
            ['etablissement_id' => $etab->id, 'matricule' => $matricule],
            [
                'nom'            => $nom,
                'prenom'         => $prenom,
                'sexe'           => $sexe,
                'date_naissance' => $dateNaissance,
                'lieu_naissance' => 'Kinshasa',
                'statut'         => 'inscrit',
            ]
        );

        // Inscription
        Inscription::firstOrCreate(
            ['eleve_id' => $eleve->id, 'classe_id' => $classe->id, 'annee_scolaire_id' => $annee->id],
            [
                'date_inscription' => $annee->date_debut,
                'statut'           => 'active',
                'numero_ordre'     => 998,
                'user_id'          => $admin->id,
            ]
        );

        // Lien parent→élève (idempotent via syncPivot-like approach)
        if (! $parent->eleves()->where('eleve_id', $eleve->id)->exists()) {
            $parent->eleves()->attach($eleve->id, [
                'lien'          => $lien,
                'est_principal' => $estPrincipal,
                'peut_consulter'=> $peutConsulter,
            ]);
        }

        // Notes
        $this->seedNotesForEleve($eleve->id, $classe->id, $annee->id, $perfLevel);

        // Absences
        $this->seedAbsencesForEleve($eleve->id, $classe->id, $annee->id, $admin->id, 2);

        // Bulletin T1
        if ($t1) {
            $this->seedBulletinForEleve($eleve, $classe, $annee->id, $t1, null, $admin);
        }

        return $eleve;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  3. ENSEIGNANT DÉMO
    // ─────────────────────────────────────────────────────────────────────────

    private function seedEnseignantDemo(
        Etablissement $etab,
        AnneeScolaire $annee,
        User $direction
    ): void {
        $user = User::firstOrCreate(
            ['etablissement_id' => $etab->id, 'email' => 'enseignant.demo@school.test'],
            [
                'nom'      => 'Demo',
                'prenom'   => 'Enseignant',
                'password' => Hash::make(self::PASSWORD),
                'statut'   => 'actif',
            ]
        );
        $user->syncRoles(['enseignant']);

        Enseignant::firstOrCreate(
            ['user_id' => $user->id, 'etablissement_id' => $etab->id],
            [
                'specialite'         => 'Mathématiques',
                'diplome'            => 'Licence en Mathématiques',
                'type_contrat'       => 'CDI',
                'charge_horaire_max' => 24,
                'date_embauche'      => '2020-09-01',
            ]
        );

        // Récupérer la matière MATH
        $mathMatiere = \App\Domains\Academic\Models\Matiere::where('etablissement_id', $etab->id)
            ->where('code', 'MATH')
            ->first();

        if (! $mathMatiere) {
            $this->command?->warn('    Matière MATH introuvable — affectations skippées.');
            return;
        }

        // Récupérer 3 classes existantes (de préférence 6e A, 5e A, 4e A)
        $targetLibelles = ['6e A', '5e A', '4e A'];
        $classes = Classe::where('etablissement_id', $etab->id)
            ->where('annee_scolaire_id', $annee->id)
            ->whereIn('libelle', $targetLibelles)
            ->get();

        // Fallback si certaines n'existent pas
        if ($classes->count() < 2) {
            $classes = Classe::where('etablissement_id', $etab->id)
                ->where('annee_scolaire_id', $annee->id)
                ->take(3)
                ->get();
        }

        $t1 = Periode::where('annee_scolaire_id', $annee->id)->orderBy('rang')->first();
        $typeEval = TypeEvaluation::where('etablissement_id', $etab->id)->first();

        foreach ($classes as $classe) {
            // Affectation idempotente
            AffectationEnseignant::firstOrCreate(
                [
                    'user_id'           => $user->id,
                    'classe_id'         => $classe->id,
                    'matiere_id'        => $mathMatiere->id,
                    'annee_scolaire_id' => $annee->id,
                ],
            );

            // Évaluation "brouillon" pour que l'enseignant puisse saisir des notes
            $evalExist = Evaluation::where('classe_id', $classe->id)
                ->where('matiere_id', $mathMatiere->id)
                ->where('statut', 'brouillon')
                ->where('user_createur_id', $user->id)
                ->exists();

            if (! $evalExist) {
                Evaluation::create([
                    'classe_id'          => $classe->id,
                    'matiere_id'         => $mathMatiere->id,
                    'periode_id'         => $t1?->id,
                    'type_evaluation_id' => $typeEval?->id,
                    'libelle'            => 'Contrôle N°1 – Mathématiques (' . $classe->libelle . ')',
                    'date_eval'          => now()->subDays(rand(3, 14))->toDateString(),
                    'bareme'             => 20,
                    'statut'             => 'brouillon',
                    'user_createur_id'   => $user->id,
                ]);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Crée des notes pour toutes les évaluations validées (statut != brouillon)
     * de la classe pour cet élève. Saute si la note existe déjà.
     *
     * @param float $perfLevel  0.0–1.0 représentant le niveau de l'élève
     */
    private function seedNotesForEleve(
        int $eleveId,
        int $classeId,
        int $anneeId,
        float $perfLevel
    ): void {
        $evaluations = Evaluation::where('classe_id', $classeId)
            ->whereNotIn('statut', ['brouillon'])
            ->get();

        if ($evaluations->isEmpty()) {
            return;
        }

        $existing = Note::where('eleve_id', $eleveId)
            ->whereIn('evaluation_id', $evaluations->pluck('id'))
            ->pluck('evaluation_id')
            ->flip();

        $rows = [];
        $now  = now()->toDateTimeString();

        foreach ($evaluations as $eval) {
            if ($existing->has($eval->id)) {
                continue;
            }

            // Variation aléatoire ±15 % autour du niveau de base
            $variance = ($perfLevel + (rand(-15, 15) / 100));
            $variance = max(0.05, min(1.0, $variance));
            $valeur   = round($variance * (float) $eval->bareme, 1);

            $rows[] = [
                'evaluation_id' => $eval->id,
                'eleve_id'      => $eleveId,
                'valeur'        => $valeur,
                'code_absence'  => null,
                'appreciation'  => $this->appreciation($valeur, (float) $eval->bareme),
                'est_rattrapage'=> false,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        if (! empty($rows)) {
            DB::table('notes')->insertOrIgnore($rows);
        }
    }

    private function seedAbsencesForEleve(
        int $eleveId,
        int $classeId,
        int $anneeId,
        int $saisieUserId,
        int $count
    ): void {
        $now = now()->toDateTimeString();

        for ($i = 0; $i < $count; $i++) {
            $date = now()->subDays(rand(5, 80));
            if ($date->isWeekend()) {
                $date->addDay();
            }

            DB::table('absences')->insertOrIgnore([
                'eleve_id'          => $eleveId,
                'classe_id'         => $classeId,
                'annee_scolaire_id' => $anneeId,
                'date_absence'      => $date->toDateString(),
                'type'              => $i === 0 ? 'retard' : 'absence',
                'motif'             => $i % 2 === 0 ? 'Maladie' : null,
                'justifiee'         => $i % 3 === 0,
                'user_saisie_id'    => $saisieUserId,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    private function seedBulletinForEleve(
        Eleve $eleve,
        Classe $classe,
        int $anneeId,
        Periode $t1,
        ?object $inscription,
        User $validateur
    ): void {
        // Calculer une moyenne approximative depuis les notes
        $notes = Note::whereHas('evaluation', fn ($q) => $q->where('classe_id', $classe->id))
            ->where('eleve_id', $eleve->id)
            ->whereNull('code_absence')
            ->get();

        if ($notes->isEmpty()) {
            return;
        }

        $somme  = $notes->sum(fn ($n) => ((float) $n->valeur / 20) * 20);
        $moy    = round($somme / $notes->count(), 2);

        $apprec = match (true) {
            $moy >= 16 => 'Excellent! Félicitations.',
            $moy >= 14 => 'Très bien! Continuez.',
            $moy >= 12 => 'Bien. Des efforts à maintenir.',
            $moy >= 10 => 'Assez bien. Peut mieux faire.',
            $moy >= 8  => 'Passable. Efforts requis.',
            default    => 'Insuffisant. Doit travailler davantage.',
        };

        $effectif = Inscription::where('classe_id', $classe->id)
            ->where('annee_scolaire_id', $anneeId)
            ->count();

        Bulletin::firstOrCreate(
            [
                'eleve_id'          => $eleve->id,
                'annee_scolaire_id' => $anneeId,
                'periode_id'        => $t1->id,
                'type'              => 'periodique',
            ],
            [
                'classe_id'             => $classe->id,
                'moyenne_generale'      => $moy,
                'rang_general'          => rand(3, 12),
                'effectif_classe'       => max(1, $effectif),
                'moyenne_classe_min'    => round($moy * 0.75, 2),
                'moyenne_classe_max'    => min(20, round($moy * 1.15, 2)),
                'moyenne_classe_moy'    => round($moy * 0.95, 2),
                'appreciation_generale' => $apprec,
                'statut'                => 'valide',
                'user_validateur_id'    => $validateur->id,
                'date_generation'       => now(),
            ]
        );
    }

    private function seedFactureForEleve(
        Eleve $eleve,
        Inscription $inscription,
        AnneeScolaire $annee,
        User $admin
    ): void {
        $ref = 'FAC-DEMO-SCOL-' . $eleve->id;

        if (Facture::where('reference', $ref)->exists()) {
            return;
        }

        // Trouver le montant de scolarité pour le niveau de la classe
        $classe     = Classe::find($inscription->classe_id);
        $fraisScol  = Frais::where('code', 'SCOL')->where('etablissement_id', $eleve->etablissement_id)->first();

        if (! $fraisScol || ! $classe) {
            return;
        }

        $tarif = TarificationFrais::where('frais_id', $fraisScol->id)
            ->where('annee_scolaire_id', $annee->id)
            ->where('niveau_id', $classe->niveau_id)
            ->first();

        $montant = (float) ($tarif?->montant ?? $fraisScol->montant_defaut);
        $paye    = round($montant * 0.5, 0); // 50% payé

        $facture = Facture::create([
            'eleve_id'          => $eleve->id,
            'inscription_id'    => $inscription->id,
            'annee_scolaire_id' => $annee->id,
            'reference'         => $ref,
            'date_emission'     => now()->subDays(60)->toDateString(),
            'date_echeance'     => now()->addDays(30)->toDateString(),
            'montant_total'     => $montant,
            'montant_remise'    => 0,
            'montant_du'        => $montant - $paye,
            'montant_paye'      => $paye,
            'statut'            => 'partielle',
            'user_id'           => $admin->id,
        ]);

        Paiement::create([
            'facture_id'         => $facture->id,
            'date_paiement'      => now()->subDays(45)->toDateString(),
            'montant'            => $paye,
            'mode'               => 'mobile_money',
            'statut'             => 'valide',
            'numero_recu'        => 'RC-DEMO-' . $eleve->id,
            'user_encaisseur_id' => $admin->id,
        ]);
    }

    private function appreciation(float $valeur, float $bareme = 20): string
    {
        $pct = $bareme > 0 ? $valeur / $bareme : 0;

        return match (true) {
            $pct >= 0.75 => 'Excellent! Continuez ainsi.',
            $pct >= 0.60 => 'Bien. Des efforts à maintenir.',
            $pct >= 0.50 => 'Assez bien. Peut mieux faire.',
            default      => 'Des efforts supplémentaires requis.',
        };
    }
}
