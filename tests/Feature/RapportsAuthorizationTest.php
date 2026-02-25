<?php

namespace Tests\Feature;

use App\Domains\Core\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RapportsAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rapports_index_requires_rapports_view_permission(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get(route('rapports.index'))
            ->assertForbidden();

        $user->givePermissionTo(Permission::findOrCreate('rapports.view', 'web'));

        $this->actingAs($user)
            ->get(route('rapports.index'))
            ->assertOk();
    }

    public function test_rapports_export_requires_rapports_export_permission(): void
    {
        $user = $this->makeUser();
        $user->givePermissionTo(Permission::findOrCreate('rapports.view', 'web'));

        $this->actingAs($user)
            ->get(route('rapports.export-excel', ['type' => 'eleves']))
            ->assertForbidden();
    }

    private function makeUser(): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etab = Etablissement::create([
            'nom' => 'Etab Test',
            'statut' => 'actif',
        ]);

        return User::factory()->create([
            'etablissement_id' => $etab->id,
            'statut' => 'actif',
        ]);
    }
}
