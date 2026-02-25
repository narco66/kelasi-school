# Documentation Technique - Sprint 10

## Architecture de securite (etat actuel)

- Authentification Laravel (session web)
- RBAC via `spatie/laravel-permission`
- Middleware Inertia partage:
  - utilisateur courant
  - roles / permissions
  - annee active
  - notifications
- Autorisations:
  - controleurs via `authorize('permission.action')`
  - socle policies (Sprint 10) via `TenantPermissionPolicy`

## Socle Policy Sprint 10

### Fichier

- `app/Policies/TenantPermissionPolicy.php`

### Role

- Traduit une action policy (`view/create/update/delete`) vers une permission Spatie
- Verifie l'appartenance au meme `etablissement` pour les modeles mappes
- Suit les relations frequentes:
  - `etablissement`
  - `anneeScolaire`
  - `cycle`
  - `classe`
  - `frais`

### Mapping des modeles

- Core: `Etablissement`, `AnneeScolaire`, `Cycle`, `Niveau`, `Classe`, `Salle`
- Academique: `Matiere`, `CoefficientMatiere`, `Periode`, `TypeEvaluation`, `Evaluation`, `Bulletin`
- People: `Eleve`, `ParentEleve`, `Enseignant`, `Absence`, `Inscription`
- Finance: `Frais`, `TarificationFrais`, `Facture`, `Paiement`, `Caisse`
- Timetable: `CreneauHoraire`, `Seance`

## Enregistrement des policies

### Fichier

- `app/Providers/AppServiceProvider.php`

### Ajouts Sprint 10

- `Gate::before(...)` pour `super_admin`
- Enregistrement centralise des modeles -> `TenantPermissionPolicy`

## Durcissement Reporting

### Fichier

- `app/Http/Controllers/RapportController.php`

### Regles

- `index()` -> `rapports.view`
- `exportExcel()` / `exportPdf()` -> `rapports.export`

## Seed de demo & jeux d'essai

### Seeders

- `database/seeders/DemoDataSeeder.php`
- `database/seeders/QaFixturesSeeder.php`

### Commandes utiles

```bash
php artisan db:seed
php artisan db:seed --class=Database\\Seeders\\DemoDataSeeder
php artisan db:seed --class=Database\\Seeders\\QaFixturesSeeder
```

## Tests ajoutes (Sprint 10)

- `tests/Unit/TenantPermissionPolicyTest.php`
- `tests/Feature/RapportsAuthorizationTest.php`

### Lancement

```bash
php artisan test
```

## Limites connues

- Les controleurs utilisent encore majoritairement des permissions string directement.
- Les policies sont un socle de centralisation; la migration complete vers policies modeles reste a faire.
- Audit trail non uniforme sur tous workflows critiques.
