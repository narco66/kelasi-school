<?php

namespace App\Providers;

use App\Policies\BulletinPolicy;
use App\Policies\CaissePolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\FacturePolicy;
use App\Policies\PaiementPolicy;
use App\Policies\PortailElevePolicy;
use App\Policies\PortailEnseignantPolicy;
use App\Policies\PortailParentPolicy;
use App\Policies\TenantPermissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Super-admin bypass – must remain here (Gate-level) so it fires
        // before any policy or ability check, including guest-accessible routes.
        Gate::before(function ($user, string $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('super_admin')
                ? true
                : null;
        });

        Gate::policy(\App\Domains\Finance\Models\Facture::class, FacturePolicy::class);
        Gate::policy(\App\Domains\Finance\Models\Paiement::class, PaiementPolicy::class);
        Gate::policy(\App\Domains\Finance\Models\Caisse::class, CaissePolicy::class);
        Gate::policy(\App\Domains\Academic\Models\Bulletin::class, BulletinPolicy::class);
        Gate::policy(\App\Domains\Academic\Models\Evaluation::class, EvaluationPolicy::class);

        // Portail policies (Élève, Parent, Enseignant)
        Gate::policy(\App\Domains\People\Models\Eleve::class . '@portail', PortailElevePolicy::class);
        Gate::policy(\App\Domains\Academic\Models\Evaluation::class . '@portail', PortailEnseignantPolicy::class);
        Gate::define('portail.eleve.view', [PortailElevePolicy::class, 'view']);
        Gate::define('portail.parent.view', [PortailParentPolicy::class, 'view']);
        Gate::define('portail.enseignant.saisirNotes', [PortailEnseignantPolicy::class, 'saisirNotes']);
        Gate::define('portail.enseignant.voirClasse', [PortailEnseignantPolicy::class, 'voirClasse']);

        foreach ($this->policyModels() as $modelClass) {
            Gate::policy($modelClass, TenantPermissionPolicy::class);
        }
    }

    /**
     * Central policy coverage list for tenant-scoped resources.
     *
     * @return array<int, class-string>
     */
    private function policyModels(): array
    {
        return [
            \App\Domains\Core\Models\Etablissement::class,
            \App\Domains\Core\Models\AnneeScolaire::class,
            \App\Domains\Core\Models\Cycle::class,
            \App\Domains\Core\Models\Niveau::class,
            \App\Domains\Core\Models\Classe::class,
            \App\Domains\Core\Models\Salle::class,
            \App\Domains\Academic\Models\Matiere::class,
            \App\Domains\Academic\Models\CoefficientMatiere::class,
            \App\Domains\Academic\Models\Periode::class,
            \App\Domains\Academic\Models\TypeEvaluation::class,
            \App\Domains\People\Models\Eleve::class,
            \App\Domains\People\Models\ParentEleve::class,
            \App\Domains\People\Models\Enseignant::class,
            \App\Domains\People\Models\Absence::class,
            \App\Domains\People\Models\Inscription::class,
            \App\Domains\Finance\Models\Frais::class,
            \App\Domains\Finance\Models\TarificationFrais::class,
            \App\Domains\Timetable\Models\CreneauHoraire::class,
            \App\Domains\Timetable\Models\Seance::class,
        ];
    }
}
