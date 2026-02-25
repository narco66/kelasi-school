<?php

namespace Tests\Feature;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\Core\Models\Etablissement;
use App\Domains\Finance\Models\Frais;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FraisAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_writes_audit_logs_for_frais_create_and_update(): void
    {
        $user = $this->makeUserWithPermission('frais.manage');

        $this->actingAs($user)->post(route('parametrage.frais.store'), [
            'code' => 'SCOL',
            'libelle' => 'Scolarite',
            'periodicite' => 'mensuel',
            'montant_defaut' => 100000,
            'obligatoire' => true,
            'compte_comptable' => '706100',
        ])->assertRedirect();

        $frais = Frais::where('code', 'SCOL')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'finance.frais.create',
            'objet_type' => 'Frais',
            'objet_id' => $frais->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->patch(route('parametrage.frais.update', $frais), [
            'code' => 'SCOL',
            'libelle' => 'Scolarite mensuelle',
            'periodicite' => 'mensuel',
            'montant_defaut' => 120000,
            'obligatoire' => true,
            'compte_comptable' => '706100',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'finance.frais.update',
            'objet_type' => 'Frais',
            'objet_id' => $frais->id,
            'user_id' => $user->id,
        ]);

        $createLog = AuditLog::where('action', 'finance.frais.create')->latest('id')->first();
        $updateLog = AuditLog::where('action', 'finance.frais.update')->latest('id')->first();

        $this->assertSame('SCOL', $createLog?->nouvelle_valeur['code'] ?? null);
        $this->assertSame('Scolarite mensuelle', $updateLog?->nouvelle_valeur['libelle'] ?? null);
        $this->assertSame('Scolarite', $updateLog?->ancienne_valeur['libelle'] ?? null);
    }

    private function makeUserWithPermission(string $permission): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $etab = Etablissement::create([
            'nom' => 'Etab Audit',
            'statut' => 'actif',
        ]);

        $user = User::factory()->create([
            'etablissement_id' => $etab->id,
            'statut' => 'actif',
        ]);

        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));

        return $user;
    }
}
