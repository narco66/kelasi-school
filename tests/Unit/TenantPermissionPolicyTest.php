<?php

namespace Tests\Unit;

use App\Domains\Core\Models\Etablissement;
use App\Domains\Finance\Models\Frais;
use App\Models\User;
use App\Policies\TenantPermissionPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantPermissionPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allows_access_for_same_tenant_with_permission(): void
    {
        $policy = new TenantPermissionPolicy();

        [$user, $sameTenantFrais] = $this->makeUserAndFraisFixture();
        $user->givePermissionTo(Permission::findOrCreate('frais.view', 'web'));

        $this->assertTrue($policy->view($user, $sameTenantFrais));
    }

    public function test_it_denies_access_for_other_tenant_even_with_permission(): void
    {
        $policy = new TenantPermissionPolicy();

        [$user, , $otherTenantFrais] = $this->makeUserAndFraisFixture();
        $user->givePermissionTo(Permission::findOrCreate('frais.view', 'web'));

        $this->assertFalse($policy->view($user, $otherTenantFrais));
    }

    public function test_create_falls_back_to_manage_permission(): void
    {
        $policy = new TenantPermissionPolicy();

        [$user] = $this->makeUserAndFraisFixture();
        $user->givePermissionTo(Permission::findOrCreate('frais.manage', 'web'));

        $this->assertTrue($policy->create($user, Frais::class));
    }

    private function makeUserAndFraisFixture(): array
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etabA = Etablissement::create(['nom' => 'Etab A', 'statut' => 'actif']);
        $etabB = Etablissement::create(['nom' => 'Etab B', 'statut' => 'actif']);

        $user = User::factory()->create([
            'etablissement_id' => $etabA->id,
            'statut' => 'actif',
        ]);

        $fraisA = Frais::create([
            'etablissement_id' => $etabA->id,
            'code' => 'SCOLA',
            'libelle' => 'Scolarite A',
            'periodicite' => 'mensuel',
            'montant_defaut' => 1000,
            'obligatoire' => true,
        ]);

        $fraisB = Frais::create([
            'etablissement_id' => $etabB->id,
            'code' => 'SCOLB',
            'libelle' => 'Scolarite B',
            'periodicite' => 'mensuel',
            'montant_defaut' => 1000,
            'obligatoire' => true,
        ]);

        return [$user, $fraisA, $fraisB];
    }
}
