<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TenantPermissionPolicy
{
    /**
     * Resource prefix mapping used to translate policy actions to permission names.
     *
     * @var array<class-string, string>
     */
    protected array $prefixes = [
        \App\Domains\Core\Models\Etablissement::class => 'etablissement',
        \App\Domains\Core\Models\AnneeScolaire::class => 'annees',
        \App\Domains\Core\Models\Cycle::class => 'cycles',
        \App\Domains\Core\Models\Niveau::class => 'niveaux',
        \App\Domains\Core\Models\Classe::class => 'classes',
        \App\Domains\Core\Models\Salle::class => 'salles',
        \App\Domains\Academic\Models\Matiere::class => 'matieres',
        \App\Domains\Academic\Models\CoefficientMatiere::class => 'coefficients',
        \App\Domains\Academic\Models\Periode::class => 'periodes',
        \App\Domains\Academic\Models\TypeEvaluation::class => 'type_evaluations',
        \App\Domains\Academic\Models\Evaluation::class => 'evaluations',
        \App\Domains\Academic\Models\Bulletin::class => 'bulletins',
        \App\Domains\People\Models\Eleve::class => 'eleves',
        \App\Domains\People\Models\ParentEleve::class => 'parents',
        \App\Domains\People\Models\Enseignant::class => 'enseignants',
        \App\Domains\People\Models\Absence::class => 'absences',
        \App\Domains\People\Models\Inscription::class => 'inscriptions',
        \App\Domains\Finance\Models\Frais::class => 'frais',
        \App\Domains\Finance\Models\TarificationFrais::class => 'tarifications',
        \App\Domains\Finance\Models\Facture::class => 'factures',
        \App\Domains\Finance\Models\Paiement::class => 'paiements',
        \App\Domains\Finance\Models\Caisse::class => 'caisse',
        \App\Domains\Timetable\Models\CreneauHoraire::class => 'edt',
        \App\Domains\Timetable\Models\Seance::class => 'edt',
    ];

    /**
     * Intercept every policy ability before it reaches the dedicated method.
     *
     * Laravel strips the model class-string from $arguments before calling
     * viewAny() / create(), so those methods cannot receive it as a parameter.
     * The policy before() hook is invoked with the full, unstripped $arguments,
     * giving us the only reliable place to perform class-level permission checks.
     */
    public function before(User $user, string $ability, mixed ...$args): ?bool
    {
        if (in_array($ability, ['viewAny', 'create'], true)
            && isset($args[0])
            && is_string($args[0])
            && class_exists($args[0])
        ) {
            return $ability === 'viewAny'
                ? $this->checkClassPermission($user, $args[0], ['view'])
                : $this->checkClassPermission($user, $args[0], ['create', 'manage']);
        }

        return null;
    }

    /**
     * @param string|null $modelClass  Populated via before(); null is a safe-guard
     *                                  in case the Gate strips it unexpectedly.
     */
    public function viewAny(User $user, ?string $modelClass = null): bool
    {
        if ($modelClass === null) {
            return false;
        }

        return $this->checkClassPermission($user, $modelClass, ['view']);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->checkModelPermission($user, $model, ['view']);
    }

    /** @param string|null $modelClass  See viewAny() doc-block. */
    public function create(User $user, ?string $modelClass = null): bool
    {
        if ($modelClass === null) {
            return false;
        }

        return $this->checkClassPermission($user, $modelClass, ['create', 'manage']);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->checkModelPermission($user, $model, ['edit', 'manage']);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->checkModelPermission($user, $model, ['delete', 'manage']);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->delete($user, $model);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $this->delete($user, $model);
    }

    protected function checkClassPermission(User $user, string $modelClass, array $actions): bool
    {
        $prefix = $this->prefixes[$modelClass] ?? null;

        if (! $prefix) {
            return false;
        }

        return $this->userHasAnyPermission($user, $prefix, $actions);
    }

    protected function checkModelPermission(User $user, Model $model, array $actions): bool
    {
        $prefix = $this->prefixes[$model::class] ?? null;

        if (! $prefix) {
            return false;
        }

        if (! $this->sameTenant($user, $model)) {
            return false;
        }

        return $this->userHasAnyPermission($user, $prefix, $actions);
    }

    protected function userHasAnyPermission(User $user, string $prefix, array $actions): bool
    {
        foreach ($actions as $action) {
            if ($user->can("{$prefix}.{$action}")) {
                return true;
            }
        }

        return false;
    }

    protected function sameTenant(User $user, Model $model): bool
    {
        $userEtablissementId = (int) ($user->etablissement_id ?? 0);

        if ($userEtablissementId <= 0) {
            return false;
        }

        $modelEtablissementId = $this->resolveEtablissementId($model);

        return $modelEtablissementId !== null && $modelEtablissementId === $userEtablissementId;
    }

    protected function resolveEtablissementId(Model $model, int $depth = 0): ?int
    {
        if ($depth > 3) {
            return null;
        }

        if (array_key_exists('etablissement_id', $model->getAttributes())) {
            return $model->getAttribute('etablissement_id') !== null
                ? (int) $model->getAttribute('etablissement_id')
                : null;
        }

        foreach (['etablissement', 'anneeScolaire', 'cycle', 'classe', 'frais'] as $relation) {
            if (! method_exists($model, $relation)) {
                continue;
            }

            $related = $model->relationLoaded($relation)
                ? $model->getRelation($relation)
                : $model->{$relation}()->first();

            if ($related instanceof Model) {
                $resolved = $this->resolveEtablissementId($related, $depth + 1);
                if ($resolved !== null) {
                    return $resolved;
                }
            }
        }

        return null;
    }
}
