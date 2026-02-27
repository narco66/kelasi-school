<?php

namespace Tests\Feature\Portail;

use App\Domains\Core\Models\Etablissement;
use App\Domains\People\Models\Eleve;
use App\Domains\People\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortailParentTest extends TestCase
{
    use RefreshDatabase;

    private function setup(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etab = Etablissement::create(['nom' => 'Ecole Test', 'statut' => 'actif']);

        // Créer le parent
        $userParent = User::factory()->create(['etablissement_id' => $etab->id, 'statut' => 'actif']);
        Role::findOrCreate('parent', 'web');
        $userParent->assignRole('parent');

        $parent = ParentEleve::create([
            'etablissement_id' => $etab->id,
            'user_id'          => $userParent->id,
            'nom'              => 'Martin',
            'prenom'           => 'Paul',
        ]);

        // Créer l'élève lié au parent
        $userEleve = User::factory()->create(['etablissement_id' => $etab->id, 'statut' => 'actif']);
        Role::findOrCreate('eleve', 'web');
        $userEleve->assignRole('eleve');

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'user_id'          => $userEleve->id,
            'nom'              => 'Martin',
            'prenom'           => 'Pierre',
            'sexe'             => 'M',
            'statut'           => 'actif',
        ]);

        // Lier avec peut_consulter = true
        $parent->eleves()->attach($eleve->id, [
            'lien'          => 'père',
            'est_principal' => true,
            'peut_consulter'=> true,
        ]);

        // Créer un autre élève NON lié
        $autreEleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'nom'              => 'Autre',
            'prenom'           => 'Eleve',
            'sexe'             => 'F',
            'statut'           => 'actif',
        ]);

        return compact('userParent', 'parent', 'eleve', 'autreEleve', 'etab');
    }

    public function test_parent_peut_voir_son_dashboard(): void
    {
        ['userParent' => $userParent] = $this->setup();

        $this->actingAs($userParent)
            ->get(route('portail.parent.index'))
            ->assertOk();
    }

    public function test_parent_peut_voir_notes_de_son_enfant(): void
    {
        ['userParent' => $userParent, 'eleve' => $eleve] = $this->setup();

        $this->actingAs($userParent)
            ->get(route('portail.parent.enfant.notes', $eleve))
            ->assertOk();
    }

    public function test_parent_peut_voir_absences_de_son_enfant(): void
    {
        ['userParent' => $userParent, 'eleve' => $eleve] = $this->setup();

        $this->actingAs($userParent)
            ->get(route('portail.parent.enfant.absences', $eleve))
            ->assertOk();
    }

    public function test_parent_ne_peut_pas_voir_notes_autre_eleve(): void
    {
        ['userParent' => $userParent, 'autreEleve' => $autreEleve] = $this->setup();

        $this->actingAs($userParent)
            ->get(route('portail.parent.enfant.notes', $autreEleve))
            ->assertForbidden();
    }

    public function test_eleve_ne_peut_pas_acceder_portail_parent(): void
    {
        $data = $this->setup();
        $userEleve = $data['eleve']->user;

        $this->actingAs($userEleve)
            ->get(route('portail.parent.index'))
            ->assertForbidden();
    }

    public function test_non_authentifie_redirige_vers_login(): void
    {
        $this->get(route('portail.parent.index'))
            ->assertRedirect(route('login'));
    }
}
