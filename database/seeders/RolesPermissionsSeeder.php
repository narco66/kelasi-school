<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Établissement
            'etablissement.view', 'etablissement.edit',

            // Années scolaires
            'annees.view', 'annees.create', 'annees.edit', 'annees.activate', 'annees.cloture',

            // Cycles / Niveaux / Classes
            'cycles.view', 'cycles.manage',
            'niveaux.view', 'niveaux.manage',
            'classes.view', 'classes.manage',
            'salles.view', 'salles.manage',

            // Matières
            'matieres.view', 'matieres.manage',
            'coefficients.view', 'coefficients.manage',

            // Périodes / Types éval
            'periodes.view', 'periodes.manage',
            'type_evaluations.view', 'type_evaluations.manage',

            // Frais / Tarifications
            'frais.view', 'frais.manage',
            'tarifications.view', 'tarifications.manage',

            // Élèves
            'eleves.view', 'eleves.create', 'eleves.edit', 'eleves.delete',
            'eleves.view_financier', 'eleves.view_discipline',

            // Parents
            'parents.view', 'parents.manage',

            // Inscriptions
            'inscriptions.view', 'inscriptions.create', 'inscriptions.edit', 'inscriptions.cancel',

            // Enseignants
            'enseignants.view', 'enseignants.manage',
            'affectations.view', 'affectations.manage',

            // Évaluations / Notes
            'evaluations.view', 'evaluations.create', 'evaluations.edit',
            'evaluations.soumettre', 'evaluations.valider', 'evaluations.verrouiller',
            'notes.saisir', 'notes.modifier_apres_soumission',

            // Bulletins
            'bulletins.view', 'bulletins.generer', 'bulletins.valider',
            'bulletins.verrouiller', 'bulletins.telecharger',

            // Emplois du temps
            'edt.view', 'edt.create', 'edt.edit', 'edt.valider', 'edt.publier',

            // Finance
            'factures.view', 'factures.create', 'factures.edit', 'factures.annuler',
            'paiements.view', 'paiements.encaisser', 'paiements.annuler',
            'remises.view', 'remises.create', 'remises.valider',
            'caisse.ouvrir', 'caisse.fermer', 'caisse.view',

            // Reporting
            'rapports.view', 'rapports.export',

            // Audit
            'audit.view',

            // Users
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.manage_roles',

            // Discipline / Absences
            'absences.view', 'absences.saisir',
            'incidents.view', 'incidents.saisir',

            // Notifications
            'notifications.view', 'notifications.send',

            // Documents administratifs
            'documents.view', 'documents.create', 'documents.submit',
            'documents.validate', 'documents.print', 'documents.archive',
            'documents.cancel', 'documents.manage_templates', 'documents.manage_sequences',
            'billets.manage',
            'attestations.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // ─── Rôles ────────────────────────────────────────────────
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->syncPermissions(Permission::all());

        $direction = Role::firstOrCreate(['name' => 'direction']);
        $direction->syncPermissions([
            'etablissement.view', 'etablissement.edit',
            'annees.view', 'annees.activate', 'annees.cloture',
            'cycles.view', 'niveaux.view', 'classes.view', 'salles.view',
            'matieres.view', 'periodes.view', 'type_evaluations.view',
            'frais.view', 'tarifications.view',
            'eleves.view', 'eleves.create', 'eleves.edit', 'eleves.view_financier', 'eleves.view_discipline',
            'parents.view', 'inscriptions.view', 'inscriptions.create',
            'enseignants.view', 'affectations.view',
            'evaluations.view', 'evaluations.valider', 'evaluations.verrouiller',
            'notes.modifier_apres_soumission',
            'bulletins.view', 'bulletins.generer', 'bulletins.valider', 'bulletins.verrouiller', 'bulletins.telecharger',
            'edt.view', 'edt.valider', 'edt.publier',
            'factures.view', 'paiements.view', 'remises.view', 'remises.valider',
            'rapports.view', 'rapports.export',
            'audit.view',
            'users.view', 'users.create', 'users.edit',
            'absences.view', 'absences.saisir', 'incidents.view', 'incidents.saisir',
            // Documents : direction valide + signe + gère les templates
            'documents.view', 'documents.create', 'documents.submit',
            'documents.validate', 'documents.print', 'documents.archive', 'documents.cancel',
            'documents.manage_templates', 'documents.manage_sequences',
            'billets.manage', 'attestations.manage',
        ]);

        $secretariat = Role::firstOrCreate(['name' => 'secretariat']);
        $secretariat->syncPermissions([
            'eleves.view', 'eleves.create', 'eleves.edit',
            'parents.view', 'parents.manage',
            'inscriptions.view', 'inscriptions.create', 'inscriptions.edit', 'inscriptions.cancel',
            'classes.view', 'niveaux.view', 'cycles.view',
            'bulletins.view', 'bulletins.telecharger',
            'absences.view', 'absences.saisir',
            'incidents.view', 'incidents.saisir',
            'edt.view',
            'rapports.view',
            // Documents : secrétariat crée et soumet
            'documents.view', 'documents.create', 'documents.submit', 'documents.print',
            'attestations.manage',
        ]);

        $comptable = Role::firstOrCreate(['name' => 'comptable']);
        $comptable->syncPermissions([
            'eleves.view', 'eleves.view_financier',
            'factures.view', 'factures.create', 'factures.edit',
            'paiements.view', 'paiements.encaisser',
            'remises.view', 'remises.create',
            'caisse.ouvrir', 'caisse.fermer', 'caisse.view',
            'rapports.view', 'rapports.export',
            'frais.view', 'tarifications.view',
        ]);

        $enseignant = Role::firstOrCreate(['name' => 'enseignant']);
        $enseignant->syncPermissions([
            'classes.view', 'niveaux.view', 'eleves.view',
            'evaluations.view', 'evaluations.create', 'evaluations.edit', 'evaluations.soumettre',
            'notes.saisir',
            'bulletins.view',
            'edt.view',
            'absences.saisir', 'absences.view',
            'incidents.view', 'incidents.saisir',
            'rapports.view',
        ]);

        $surveillant = Role::firstOrCreate(['name' => 'surveillant_general']);
        $surveillant->syncPermissions([
            'eleves.view', 'eleves.view_discipline',
            'absences.view', 'absences.saisir',
            'incidents.view', 'incidents.saisir',
            'edt.view', 'edt.create', 'edt.edit', 'edt.valider',
            'classes.view', 'niveaux.view',
            'rapports.view',
            // Documents : CPE/Surveillant valide les billets
            'documents.view', 'documents.create', 'documents.submit',
            'documents.validate', 'documents.print', 'documents.cancel',
            'billets.manage',
        ]);

        $parent = Role::firstOrCreate(['name' => 'parent']);
        $parent->syncPermissions([
            'bulletins.view', 'bulletins.telecharger',
            'factures.view',
        ]);

        $eleve = Role::firstOrCreate(['name' => 'eleve']);
        $eleve->syncPermissions([
            'bulletins.view', 'bulletins.telecharger',
            'edt.view',
        ]);

        $this->command->info('Rôles et permissions créés avec succès.');
    }
}
