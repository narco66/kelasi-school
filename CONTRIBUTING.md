# Guide de contribution — Kelasi School

Merci de l'intérêt que vous portez à ce projet ! Ce document explique comment contribuer de façon efficace.

---

## Table des matières

1. [Code de conduite](#code-de-conduite)
2. [Signaler un bug](#signaler-un-bug)
3. [Proposer une fonctionnalité](#proposer-une-fonctionnalité)
4. [Workflow de contribution](#workflow-de-contribution)
5. [Standards de code](#standards-de-code)
6. [Tests](#tests)
7. [Commits et messages](#commits-et-messages)

---

## Code de conduite

Ce projet adopte un environnement bienveillant et respectueux. Toute forme de harcèlement, discrimination ou comportement irrespectueux est inacceptable.

---

## Signaler un bug

1. Vérifier que le bug n'est pas déjà [signalé dans les issues](../../issues)
2. Ouvrir une nouvelle issue avec le template **Bug report**
3. Inclure :
   - **Description claire** du comportement attendu vs observé
   - **Étapes pour reproduire** (minimal reproductible example)
   - **Version PHP, Laravel, Node.js**
   - **Logs pertinents** (`storage/logs/laravel.log`)

---

## Proposer une fonctionnalité

1. Ouvrir une issue avec le template **Feature request** avant de coder
2. Décrire le **problème résolu** et la **solution proposée**
3. Attendre un retour des mainteneurs avant d'ouvrir une PR

---

## Workflow de contribution

### 1. Forker et cloner

```bash
git clone https://github.com/<votre-fork>/kelasi-school.git
cd kelasi-school
git remote add upstream https://github.com/<org>/kelasi-school.git
```

### 2. Créer une branche

```bash
# Branche depuis master, nommage en kebab-case descriptif
git checkout master
git pull upstream master
git checkout -b feat/nom-de-la-fonctionnalite
# ou
git checkout -b fix/description-du-bug
```

Préfixes acceptés : `feat/`, `fix/`, `docs/`, `refactor/`, `test/`, `chore/`

### 3. Installer l'environnement

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
```

### 4. Développer

Suivre les [standards de code](#standards-de-code) décrits ci-dessous.

### 5. Lancer les tests

```bash
php artisan test
```

Tous les tests doivent passer avant de soumettre une PR.

### 6. Lint PHP

```bash
./vendor/bin/pint
```

### 7. Ouvrir une Pull Request

- Titre clair et descriptif
- Description expliquant **ce qui change et pourquoi**
- Référencer l'issue associée (`Closes #123`)
- Cocher toutes les cases du template de PR

---

## Standards de code

### PHP

- Style : **PSR-12** via [Laravel Pint](https://laravel.com/docs/pint)
- Typage fort : toujours typer les paramètres et retours de méthodes
- Pas de logique métier dans les contrôleurs — utiliser les Services dans `app/Domains/`
- Respecter l'architecture **Domain-Driven Design** :
  - Modèles → `app/Domains/{Domain}/Models/`
  - Services → `app/Domains/{Domain}/Services/`
  - Policies → `app/Policies/`

```bash
# Formater automatiquement
./vendor/bin/pint

# Vérifier sans modifier
./vendor/bin/pint --test
```

### Vue / JavaScript

- **Vue 3 Composition API** avec `<script setup>`
- Props typées avec `defineProps<{...}>()`
- Pas de logique dans les templates — déplacer dans des `computed` ou des fonctions
- Icônes : `@heroicons/vue` ou `lucide-vue-next` (pas d'inline SVG)

### Migrations

- Toujours écrire la méthode `down()` correctement
- Ne **jamais modifier** une migration existante déjà commitée
- Noms des colonnes en `snake_case`, contraintes explicitement nommées

### Seeders

- Tous les seeders doivent être **idempotents** (`firstOrCreate`, `updateOrCreate`)
- Ne pas modifier `DemoDataSeeder.php` — créer de nouveaux seeders supplémentaires

---

## Tests

### Organisation

```
tests/
├── Feature/
│   ├── Portail/         # Tests portails (élève, parent, enseignant)
│   └── …
└── Unit/
```

### Écrire un test

```php
// tests/Feature/Portail/MonTest.php
class MonTest extends TestCase
{
    use RefreshDatabase;

    public function test_description_claire(): void
    {
        // Arrange
        $user = User::factory()->create();
        $user->assignRole('eleve');

        // Act
        $response = $this->actingAs($user)->get(route('portail.eleve.index'));

        // Assert
        $response->assertStatus(200);
    }
}
```

**Règles :**
- Noms de tests en `snake_case` et descriptifs
- Un seul comportement testé par test
- Utiliser `RefreshDatabase` pour l'isolation
- Les tests ne doivent **pas dépendre** d'un seeder spécifique

### Lancer les tests

```bash
# Tous les tests
php artisan test

# Tests en parallèle (plus rapide)
php artisan test --parallel

# Un fichier spécifique
php artisan test tests/Feature/Portail/PortailEleveTest.php

# Avec détail
php artisan test --verbose
```

---

## Commits et messages

Format : **[type]: description courte en français**

```
feat: ajouter la page de statistiques par matière
fix: corriger le calcul de moyenne quand le barème est 0
docs: mettre à jour le README avec les prérequis PHP
refactor: extraire la logique de calcul dans BulletinService
test: ajouter tests PortailEnseignant saisie notes
chore: mettre à jour les dépendances npm
```

**Types acceptés :** `feat`, `fix`, `docs`, `refactor`, `test`, `chore`, `style`

**Règles :**
- Présent de l'impératif : "ajouter" et non "ajouté" ou "ajoute"
- Pas de point final
- Maximum 72 caractères pour la première ligne
- Ajouter un corps si le changement est complexe
