<?php

namespace Tests\Feature\Portail;

use App\Domains\Core\Models\Etablissement;
use App\Domains\People\Models\Eleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortailEleveTest extends TestCase
{
    use RefreshDatabase;

    private function makeEleve(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etab = Etablissement::create(['nom' => 'Ecole Test', 'statut' => 'actif']);

        $user = User::factory()->create([
            'etablissement_id' => $etab->id,
            'statut'           => 'actif',
        ]);

        Role::findOrCreate('eleve', 'web');
        $user->assignRole('eleve');

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'user_id'          => $user->id,
            'nom'              => 'Dupont',
            'prenom'           => 'Jean',
            'sexe'             => 'M',
            'statut'           => 'actif',
        ]);

        return compact('user', 'eleve', 'etab');
    }

    private function makeOtherUser(Etablissement $etab, string $role): User
    {
        $user = User::factory()->create(['etablissement_id' => $etab->id, 'statut' => 'actif']);
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        return $user;
    }

    public function test_eleve_peut_voir_son_dashboard(): void
    {
        ['user' => $user] = $this->makeEleve();

        $this->actingAs($user)
            ->get(route('portail.eleve.index'))
            ->assertOk();
    }

    public function test_eleve_peut_voir_ses_notes(): void
    {
        ['user' => $user] = $this->makeEleve();

        $this->actingAs($user)
            ->get(route('portail.eleve.notes'))
            ->assertOk();
    }

    public function test_eleve_peut_voir_son_edt(): void
    {
        ['user' => $user] = $this->makeEleve();

        $this->actingAs($user)
            ->get(route('portail.eleve.edt'))
            ->assertOk();
    }

    public function test_eleve_peut_voir_ses_absences(): void
    {
        ['user' => $user] = $this->makeEleve();

        $this->actingAs($user)
            ->get(route('portail.eleve.absences'))
            ->assertOk();
    }

    public function test_eleve_peut_voir_ses_documents(): void
    {
        ['user' => $user] = $this->makeEleve();

        $this->actingAs($user)
            ->get(route('portail.eleve.documents'))
            ->assertOk();
    }

    public function test_parent_ne_peut_pas_acceder_portail_eleve(): void
    {
        ['etab' => $etab] = $this->makeEleve();
        $parent = $this->makeOtherUser($etab, 'parent');

        $this->actingAs($parent)
            ->get(route('portail.eleve.index'))
            ->assertForbidden();
    }

    public function test_non_authentifie_redirige_vers_login(): void
    {
        $this->get(route('portail.eleve.index'))
            ->assertRedirect(route('login'));
    }
}
