# Données Démo — École Kelasi

Ce document décrit le jeu de données "grandeur nature" disponible en environnement de développement / staging.

---

## Lancement

```bash
# Réinitialiser et re-seeder depuis zéro
php artisan migrate:fresh --seed

# Relancer uniquement les seeders démo (idempotent — sûr à relancer)
php artisan db:seed --class=DemoScaleSeeder

# Relancer uniquement les comptes portails démo
php artisan db:seed --class=DemoPortailAccountsSeeder
```

---

## Comptes de connexion

### Administration

| Rôle           | Email                        | Mot de passe |
|----------------|------------------------------|--------------|
| Super Admin    | admin@kelasi.school          | password     |
| Direction      | direction@kelasi.school      | password     |
| Comptable      | comptable@kelasi.school      | password     |
| Enseignant (1) | prof@kelasi.school           | password     |

### Portails (comptes démo dédiés)

| Portail    | Email                          | Mot de passe   | Données disponibles |
|------------|--------------------------------|----------------|---------------------|
| Élève      | `eleve.demo@school.test`       | `Password123!` | Notes T1, absences, bulletin, facture partielle |
| Parent     | `parent.demo@school.test`      | `Password123!` | 2 enfants liés avec `peut_consulter = true` |
| Enseignant | `enseignant.demo@school.test`  | `Password123!` | 3 classes (6e A, 5e A, 4e A), affectations MATH, évals brouillon |

---

## Volume des données

Après `migrate:fresh --seed`, la base contient :

| Entité         | Volume approximatif |
|----------------|---------------------|
| Élèves         | ~300                |
| Enseignants    | ~25                 |
| Parents        | ~300                |
| Classes        | 10                  |
| Matières       | 10–15               |
| Évaluations    | ~100–150            |
| Notes          | ~3 000–5 000        |
| Bulletins T1   | ~150                |
| Factures       | ~300–400            |
| Absences       | ~250–400            |
| Périodes       | 3 (trimestres)      |

---

## Architecture des seeders

```
DatabaseSeeder
├── RolesPermissionsSeeder   — 8 rôles, 79 permissions (Spatie)
├── EtablissementSeeder      — établissement, année active, cycles, niveaux, 1 classe, salles, matières primaires, périodes, 4 admins
├── DemoDataSeeder           — 6 enseignants, 9 classes, ~150 élèves+parents, affectations, EDT, évals+notes T1+T2, bulletins T1, factures, caisse, absences, notifications, audit logs
└── DemoScaleSeeder          — orchestrateur
    ├── DemoPortailAccountsSeeder  — 3 comptes démo spécifiques portails
    └── (volume) Scale enseignants → 25 total, élèves → 300 total
```

### Idempotence

Tous les seeders sont **idempotents** :
- `DemoDataSeeder` : guard `Eleve::count() >= 50` — skip si déjà peuplé
- `DemoPortailAccountsSeeder` : `firstOrCreate` sur email — toujours sûr à relancer
- `DemoScaleSeeder` : vérifie les seuils actuels et n'ajoute que la différence

---

## Scénarios de test portail

### Portail Élève (`eleve.demo@school.test`)

- Se connecter → tableau de bord avec stats
- `/portail/eleve/notes` → notes groupées par matière, badge couleur ≥10 vert / <10 rouge
- `/portail/eleve/absences` → liste des 4 absences créées
- `/portail/eleve/documents` → (vide si aucun document validé)
- `/portail/eleve/edt` → emploi du temps de la classe

### Portail Parent (`parent.demo@school.test`)

- Se connecter → tableau de bord avec 2 enfants (Pierre Kasongo en 6e A, Marie Kasongo en 5e A)
- Cliquer sur un enfant → notes, absences, EDT, documents
- Tenter d'accéder aux notes d'un élève non lié → **403 Forbidden**

### Portail Enseignant (`enseignant.demo@school.test`)

- Se connecter → tableau de bord avec affectations (3 classes, matière MATH)
- Cliquer sur une classe → liste des élèves
- Cliquer sur une évaluation "Brouillon" → **saisie de notes inline**
  - Saisir des notes dans les inputs
  - Bouton "Enregistrer les notes" → sauvegarde en BDD
- Tenter d'accéder à une classe sans affectation → **403 Forbidden**

---

## Résolution de problèmes

### "DemoDataSeeder : déjà peuplé"
Normal — le guard empêche le re-seeding si ≥ 50 élèves existent.
Pour re-seeder depuis zéro : `php artisan migrate:fresh --seed`

### Comptes démo introuvables
```bash
php artisan db:seed --class=DemoPortailAccountsSeeder
```

### Séquences de factures en conflit
Les seeders scale utilisent des préfixes distincts (`FAC-DEMO-*`, `FAC-SCL-*`)
pour éviter les conflits avec les références de `DemoDataSeeder` (`FAC-2026-INS-*`).

---

## Notes techniques

- **Rôles** gérés via Spatie Laravel-Permission
- **Sécurité portail** : Scope Services + Policies dans `app/Domains/Portal/Services/`
- **Pivot parent→élève** : table `eleve_parent`, colonne `peut_consulter = true` requise
- **Évaluations brouillon** : seul statut permettant la saisie de notes (portail enseignant)
- **Notes bulk** : insertions par batches de 500 via `DB::table('notes')->insertOrIgnore()`
