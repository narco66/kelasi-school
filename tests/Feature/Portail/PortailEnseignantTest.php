<?php

namespace Tests\Feature\Portail;

use App\Domains\Academic\Models\AffectationEnseignant;
use App\Domains\Academic\Models\Evaluation;
use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Core\Models\Classe;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Core\Models\Niveau;
use App\Domains\People\Models\Enseignant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortailEnseignantTest extends TestCase
{
    use RefreshDatabase;

    private function setup(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etab = Etablissement::create(['nom' => 'Ecole Test', 'statut' => 'actif']);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle'          => '2025-2026',
            'code'             => '2025-2026',
            'statut'           => 'active',
            'date_debut'       => '2025-09-01',
            'date_fin'         => '2026-06-30',
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle'          => '6ème',
            'code'             => '6E',
            'ordre'            => 1,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id'        => $niveau->id,
            'libelle'          => '6ème A',
            'code'             => '6A',
            'capacite'         => 30,
        ]);

        // Enseignant affecté à la classe
        $userEnseignant = User::factory()->create([
            'etablissement_id' => $etab->id,
            'statut'           => 'actif',
        ]);
        Role::findOrCreate('enseignant', 'web');
        $userEnseignant->assignRole('enseignant');

        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id'          => $userEnseignant->id,
            'specialite'       => 'Mathématiques',
        ]);

        AffectationEnseignant::create([
            'user_id'            => $userEnseignant->id,
            'classe_id'          => $classe->id,
            'annee_scolaire_id'  => $annee->id,
            'matiere_id'         => 1, // assume matiere exists or create one
        ]);

        // Autre enseignant sans affectation à cette classe
        $autreUser = User::factory()->create([
            'etablissement_id' => $etab->id,
            'statut'           => 'actif',
        ]);
        $autreUser->assignRole('enseignant');

        // Évaluation de la classe
        $evaluation = Evaluation::create([
            'classe_id'        => $classe->id,
            'matiere_id'       => 1,
            'libelle'          => 'Contrôle de Maths',
            'date_eval'        => now()->toDateString(),
            'bareme'           => 20,
            'statut'           => 'brouillon',
            'user_createur_id' => $userEnseignant->id,
        ]);

        return compact('userEnseignant', 'autreUser', 'classe', 'evaluation', 'etab');
    }

    public function test_enseignant_peut_voir_son_dashboard(): void
    {
        ['userEnseignant' => $user] = $this->setup();

        $this->actingAs($user)
            ->get(route('portail.enseignant.index'))
            ->assertOk();
    }

    public function test_enseignant_peut_voir_son_edt(): void
    {
        ['userEnseignant' => $user] = $this->setup();

        $this->actingAs($user)
            ->get(route('portail.enseignant.edt'))
            ->assertOk();
    }

    public function test_enseignant_peut_voir_eleves_de_sa_classe(): void
    {
        ['userEnseignant' => $user, 'classe' => $classe] = $this->setup();

        $this->actingAs($user)
            ->get(route('portail.enseignant.classe.eleves', $classe))
            ->assertOk();
    }

    public function test_enseignant_ne_peut_pas_voir_eleves_autre_classe(): void
    {
        ['autreUser' => $autreUser, 'classe' => $classe] = $this->setup();

        $this->actingAs($autreUser)
            ->get(route('portail.enseignant.classe.eleves', $classe))
            ->assertForbidden();
    }

    public function test_enseignant_peut_acceder_saisie_notes_sa_classe(): void
    {
        ['userEnseignant' => $user, 'evaluation' => $evaluation] = $this->setup();

        $this->actingAs($user)
            ->get(route('portail.enseignant.evaluation.notes', $evaluation))
            ->assertOk();
    }

    public function test_enseignant_ne_peut_pas_saisir_notes_autre_classe(): void
    {
        ['autreUser' => $autreUser, 'evaluation' => $evaluation] = $this->setup();

        $this->actingAs($autreUser)
            ->get(route('portail.enseignant.evaluation.notes', $evaluation))
            ->assertForbidden();
    }

    public function test_parent_ne_peut_pas_acceder_portail_enseignant(): void
    {
        $data = $this->setup();
        $etab = $data['etab'];

        $parentUser = User::factory()->create(['etablissement_id' => $etab->id, 'statut' => 'actif']);
        Role::findOrCreate('parent', 'web');
        $parentUser->assignRole('parent');

        $this->actingAs($parentUser)
            ->get(route('portail.enseignant.index'))
            ->assertForbidden();
    }

    public function test_non_authentifie_redirige_vers_login(): void
    {
        $this->get(route('portail.enseignant.index'))
            ->assertRedirect(route('login'));
    }
}
