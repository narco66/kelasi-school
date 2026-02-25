<?php

namespace Database\Seeders;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Cycle;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Core\Models\Niveau;
use App\Domains\Core\Models\Salle;
use App\Domains\Academic\Models\Matiere;
use App\Domains\Academic\Models\Periode;
use App\Domains\Academic\Models\TypeEvaluation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EtablissementSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Établissement ────────────────────────────────────────
        $etab = Etablissement::create([
            'nom'                 => 'École Kelasi',
            'sigle'               => 'EK',
            'adresse'             => 'Avenue des Écoles, N°12',
            'ville'               => 'Kinshasa',
            'pays'                => 'RDC',
            'telephone'           => '+243 81 000 0000',
            'email'               => 'info@kelasi.school',
            'devise'              => 'XAF',
            'langue'              => 'fr',
            'signataire_direction' => 'M. Jean-Pierre Mukeba',
            'signataire_titre'    => 'Directeur Général',
            'statut'              => 'actif',
        ]);

        // ─── Année scolaire ───────────────────────────────────────
        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'code'             => '2025-2026',
            'date_debut'       => '2025-09-01',
            'date_fin'         => '2026-06-30',
            'statut'           => 'active',
        ]);

        // ─── Cycles ───────────────────────────────────────────────
        $prePrimaire = Cycle::create(['etablissement_id' => $etab->id, 'libelle' => 'Pré-primaire', 'ordre' => 1]);
        $primaire    = Cycle::create(['etablissement_id' => $etab->id, 'libelle' => 'Primaire', 'ordre' => 2]);
        $secondaire  = Cycle::create(['etablissement_id' => $etab->id, 'libelle' => 'Secondaire', 'ordre' => 3]);

        // ─── Niveaux ──────────────────────────────────────────────
        Niveau::create(['cycle_id' => $prePrimaire->id, 'libelle' => 'Maternelle 1', 'ordre' => 1]);
        Niveau::create(['cycle_id' => $prePrimaire->id, 'libelle' => 'Maternelle 2', 'ordre' => 2]);
        Niveau::create(['cycle_id' => $prePrimaire->id, 'libelle' => 'Maternelle 3', 'ordre' => 3]);

        $cp  = Niveau::create(['cycle_id' => $primaire->id, 'libelle' => 'CP',  'ordre' => 1]);
        $ce1 = Niveau::create(['cycle_id' => $primaire->id, 'libelle' => 'CE1', 'ordre' => 2]);
        $ce2 = Niveau::create(['cycle_id' => $primaire->id, 'libelle' => 'CE2', 'ordre' => 3]);
        $cm1 = Niveau::create(['cycle_id' => $primaire->id, 'libelle' => 'CM1', 'ordre' => 4]);
        $cm2 = Niveau::create(['cycle_id' => $primaire->id, 'libelle' => 'CM2', 'ordre' => 5]);
        $niv6e  = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => '6e',    'ordre' => 1]);
        $niv5e  = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => '5e',    'ordre' => 2]);
        $niv4e  = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => '4e',    'ordre' => 3]);
        $niv3e  = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => '3e',    'ordre' => 4]);
        $niv2nd = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => 'Seconde', 'ordre' => 5]);
        $niv1re = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => 'Première', 'ordre' => 6]);
        $nivTle = Niveau::create(['cycle_id' => $secondaire->id, 'libelle' => 'Terminale', 'ordre' => 7]);

        // ─── Classes ──────────────────────────────────────────────
        Classe::create([
            'etablissement_id'  => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id'         => $niv6e->id,
            'libelle'           => '6e A',
            'capacite'          => 35,
        ]);

        // ─── Salles ───────────────────────────────────────────────
        Salle::create(['etablissement_id' => $etab->id, 'code' => 'S01', 'libelle' => 'Salle 01', 'type_salle' => 'standard', 'capacite' => 40]);
        Salle::create(['etablissement_id' => $etab->id, 'code' => 'S02', 'libelle' => 'Salle 02', 'type_salle' => 'standard', 'capacite' => 40]);
        Salle::create(['etablissement_id' => $etab->id, 'code' => 'LABO', 'libelle' => 'Laboratoire Sciences', 'type_salle' => 'labo', 'capacite' => 25]);
        Salle::create(['etablissement_id' => $etab->id, 'code' => 'INFO', 'libelle' => 'Salle Informatique', 'type_salle' => 'informatique', 'capacite' => 30]);

        // ─── Matières (Primaire) ──────────────────────────────────
        $matieresPrimaire = [
            ['code' => 'MATH', 'libelle' => 'Mathématiques', 'type' => 'fondamentale', 'couleur' => '#6366f1'],
            ['code' => 'FRAN', 'libelle' => 'Français',      'type' => 'fondamentale', 'couleur' => '#f59e0b'],
            ['code' => 'EVE',  'libelle' => 'Éveil',         'type' => 'fondamentale', 'couleur' => '#10b981'],
            ['code' => 'HIST', 'libelle' => 'Histoire-Géo',  'type' => 'fondamentale', 'couleur' => '#ef4444'],
            ['code' => 'ART',  'libelle' => 'Arts plastiques','type' => 'optionnelle',  'couleur' => '#8b5cf6'],
        ];

        foreach ($matieresPrimaire as $m) {
            Matiere::create(array_merge($m, ['etablissement_id' => $etab->id, 'cycle_id' => $primaire->id]));
        }

        // ─── Périodes ─────────────────────────────────────────────
        $t1 = Periode::create([
            'annee_scolaire_id' => $annee->id,
            'libelle'           => 'Trimestre 1',
            'date_debut'        => '2025-09-01',
            'date_fin'          => '2025-11-30',
            'rang'              => 1,
            'est_active'        => true,
        ]);

        Periode::create([
            'annee_scolaire_id' => $annee->id,
            'libelle'           => 'Trimestre 2',
            'date_debut'        => '2025-12-01',
            'date_fin'          => '2026-03-15',
            'rang'              => 2,
        ]);

        Periode::create([
            'annee_scolaire_id' => $annee->id,
            'libelle'           => 'Trimestre 3',
            'date_debut'        => '2026-03-16',
            'date_fin'          => '2026-06-30',
            'rang'              => 3,
        ]);

        // ─── Types d'évaluation ───────────────────────────────────
        TypeEvaluation::create(['etablissement_id' => $etab->id, 'libelle' => 'Devoir',       'bareme_defaut' => 20, 'poids' => 1.0, 'nb_min_par_periode' => 2]);
        TypeEvaluation::create(['etablissement_id' => $etab->id, 'libelle' => 'Composition',  'bareme_defaut' => 20, 'poids' => 2.0, 'nb_min_par_periode' => 1]);
        TypeEvaluation::create(['etablissement_id' => $etab->id, 'libelle' => 'Contrôle',     'bareme_defaut' => 10, 'poids' => 0.5, 'nb_min_par_periode' => 1]);
        TypeEvaluation::create(['etablissement_id' => $etab->id, 'libelle' => 'Examen',       'bareme_defaut' => 20, 'poids' => 3.0, 'nb_min_par_periode' => 1]);

        // ─── Users demo ───────────────────────────────────────────
        $admin = User::create([
            'etablissement_id' => $etab->id,
            'nom'              => 'Admin',
            'prenom'           => 'Super',
            'email'            => 'admin@kelasi.school',
            'telephone'        => '+243 81 111 1111',
            'password'         => Hash::make('password'),
            'statut'           => 'actif',
        ]);
        $admin->assignRole('super_admin');

        $directeur = User::create([
            'etablissement_id' => $etab->id,
            'nom'              => 'Mukeba',
            'prenom'           => 'Jean-Pierre',
            'email'            => 'direction@kelasi.school',
            'telephone'        => '+243 81 222 2222',
            'password'         => Hash::make('password'),
            'statut'           => 'actif',
        ]);
        $directeur->assignRole('direction');

        $prof = User::create([
            'etablissement_id' => $etab->id,
            'nom'              => 'Muteba',
            'prenom'           => 'Paul',
            'email'            => 'prof@kelasi.school',
            'telephone'        => '+243 81 333 3333',
            'password'         => Hash::make('password'),
            'statut'           => 'actif',
        ]);
        $prof->assignRole('enseignant');

        $comptable = User::create([
            'etablissement_id' => $etab->id,
            'nom'              => 'Lukusa',
            'prenom'           => 'Marie',
            'email'            => 'comptable@kelasi.school',
            'telephone'        => '+243 81 444 4444',
            'password'         => Hash::make('password'),
            'statut'           => 'actif',
        ]);
        $comptable->assignRole('comptable');

        $this->command->info('Données démo créées avec succès.');
    }
}
