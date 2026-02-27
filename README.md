<div align="center">

# 🏫 Kelasi School

**Système de gestion scolaire complet — Laravel 12 · Inertia.js v3 · Vue 3**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vue.js&logoColor=white)](https://vuejs.org)
[![Tailwind](https://img.shields.io/badge/Tailwind-CSS%204-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![License](https://img.shields.io/badge/Licence-MIT-green)](LICENSE)
[![Tests](https://img.shields.io/badge/Tests-PHPUnit%2011-blue)](tests/)

</div>

---

## Présentation

**Kelasi School** est une plateforme numérique de gestion scolaire couvrant l'ensemble du cycle de vie d'un établissement : inscriptions, emploi du temps, évaluations, bulletins, finances, documents administratifs et portails self-service pour élèves, parents et enseignants.

### Fonctionnalités principales

| Module | Description |
|--------|-------------|
| 👥 **Élèves & Parents** | Inscriptions, profils, lien parent-enfant, comptes utilisateurs |
| 📚 **Académique** | Évaluations, saisie de notes, bulletins PDF avec QR code |
| 📅 **Emploi du temps** | Grille hebdomadaire, publication, export PDF |
| 💰 **Finance** | Facturation, paiements, caisse journalière, reçus PDF |
| 📄 **Documents** | Billets de mouvement, attestations, vérification publique |
| 🔔 **Notifications** | Centre de notifications in-app |
| 📊 **Rapports** | Export Excel/PDF des données agrégées |
| 🔐 **Portails** | Espaces dédiés élève, parent et enseignant (RBAC) |
| ⚙️ **Paramétrage** | Cycles, niveaux, classes, frais, créneaux horaires |

---

## Stack technique

| Couche | Technologie | Version |
|--------|-------------|---------|
| Backend | Laravel | 12 |
| Frontend | Vue 3 + Inertia.js | 3.x |
| CSS | Tailwind CSS | 4 |
| Build | Vite | 7 |
| Auth / RBAC | Spatie Laravel-Permission | ^7.2 |
| PDF | barryvdh/laravel-dompdf | ^3.1 |
| QR Code | simplesoftwareio/simple-qrcode | ^4.2 |
| Excel | maatwebsite/excel | ^3.1 |
| Routing côté client | Ziggy | ^2.6 |
| Base de données | MySQL 8+ (SQLite pour les tests) | — |
| Tests | PHPUnit | ^11.5 |

---

## Prérequis

- **PHP** 8.2 ou supérieur avec extensions : `mbstring`, `pdo_mysql`, `gd`, `zip`, `xml`, `intl`
- **Composer** 2.x
- **Node.js** 20 LTS et npm 10+
- **MySQL** 8.0+ (ou MariaDB 10.6+)

---

## Installation

### 1. Cloner le dépôt

```bash
git clone https://github.com/<votre-org>/kelasi-school.git
cd kelasi-school
```

### 2. Installer les dépendances

```bash
composer install
npm install
```

### 3. Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Éditer `.env` et renseigner au minimum :

```dotenv
APP_NAME="Kelasi School"
APP_URL=http://kelasi-school.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kelasi_school
DB_USERNAME=root
DB_PASSWORD=votre_mot_de_passe
```

### 4. Créer la base de données

```sql
CREATE DATABASE kelasi_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Migrations et données de démonstration

```bash
# Migrations uniquement
php artisan migrate

# Migrations + données complètes (recommandé pour le développement)
php artisan migrate --seed
```

> Le seeding complet crée ~300 élèves, 25 enseignants, 10 classes, des évaluations, bulletins et factures de démonstration.

### 6. Lien de stockage et build

```bash
php artisan storage:link
npm run build
```

### 7. Lancer le serveur de développement

```bash
# Serveur PHP + Vite + Queue + Logs en parallèle
composer run dev
```

L'application est disponible sur `http://localhost:8000` (ou l'URL définie dans `APP_URL`).

---

## Comptes de démonstration

### Administration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Super Admin | `admin@kelasi.school` | `password` |
| Direction | `direction@kelasi.school` | `password` |
| Comptable | `comptable@kelasi.school` | `password` |
| Enseignant | `prof@kelasi.school` | `password` |

### Portails self-service

| Portail | E-mail | Mot de passe | Données disponibles |
|---------|--------|--------------|---------------------|
| Élève | `eleve.demo@school.test` | `Password123!` | Notes T1, absences, bulletin, facture |
| Parent | `parent.demo@school.test` | `Password123!` | 2 enfants liés |
| Enseignant | `enseignant.demo@school.test` | `Password123!` | 3 classes + évaluations à saisir |

---

## Commandes utiles

```bash
# Lancer les tests
php artisan test
# ou
composer test

# Vérifier les routes portail
php artisan route:list --name=portail

# Re-seeder les comptes portails démo (idempotent)
php artisan db:seed --class=DemoPortailAccountsSeeder

# Re-seeder les données complètes (idempotent)
php artisan db:seed --class=DemoScaleSeeder

# Réinitialiser et re-seeder depuis zéro
php artisan migrate:fresh --seed

# Build frontend
npm run build

# Dev frontend avec HMR
npm run dev

# Linter PHP (Laravel Pint)
./vendor/bin/pint

# Tinker
php artisan tinker
```

---

## Structure du projet

```
kelasi-school/
├── app/
│   ├── Domains/                # Architecture Domain-Driven Design
│   │   ├── Academic/           # Évaluations, Notes, Bulletins, EDT
│   │   ├── Comms/              # Notifications
│   │   ├── Core/               # Etablissement, AnneeScolaire, Classe…
│   │   ├── Documents/          # Billets, Attestations
│   │   ├── Finance/            # Factures, Paiements, Caisse
│   │   ├── People/             # Elève, Enseignant, Parent, Absence
│   │   └── Portal/             # Services de scope pour les portails
│   ├── Http/Controllers/
│   │   ├── Portail/            # PortailEleve, PortailParent, PortailEnseignant
│   │   └── …
│   └── Policies/               # PortailElevePolicy, PortailParentPolicy…
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RolesPermissionsSeeder.php
│       ├── EtablissementSeeder.php
│       ├── DemoDataSeeder.php          # ~150 élèves, évals, bulletins, finances
│       ├── DemoScaleSeeder.php         # Scale → 300 élèves, 25 enseignants
│       └── DemoPortailAccountsSeeder.php # 3 comptes démo portails
├── resources/
│   └── js/
│       ├── Layouts/AppLayout.vue
│       └── Pages/
│           ├── Portail/Eleve/
│           ├── Portail/Parent/
│           ├── Portail/Enseignant/
│           └── …
├── routes/web.php              # 80+ routes (16 portail, docs, finance…)
└── tests/Feature/Portail/      # Tests PHPUnit portails
```

---

## Tests

```bash
# Tous les tests
php artisan test

# Suite uniquement Feature
php artisan test --testsuite=Feature

# Tests portails uniquement
php artisan test tests/Feature/Portail/

# Avec rapport de couverture (nécessite Xdebug ou PCOV)
php artisan test --coverage
```

Les tests utilisent **SQLite in-memory** — aucune configuration de base de données nécessaire.

---

## Déploiement en production

### Variables d'environnement clés

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.com

DB_CONNECTION=mysql
DB_HOST=votre-host-mysql
DB_DATABASE=kelasi_production
DB_USERNAME=kelasi_user
DB_PASSWORD=mot_de_passe_fort

FILESYSTEM_DISK=public
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

### Commandes de déploiement

```bash
composer install --no-dev --optimize-autoloader
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
php artisan storage:link
```

### Permissions

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

## Documentation complémentaire

| Document | Description |
|----------|-------------|
| [MANUEL_UTILISATEUR.md](MANUEL_UTILISATEUR.md) | Guide complet par rôle (élève, parent, enseignant, admin) |
| [DEMO_SEED.md](DEMO_SEED.md) | Détails des données de démonstration et scénarios de test |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Guide de contribution |
| [SECURITY.md](SECURITY.md) | Politique de sécurité |

---

## Licence

Ce projet est sous licence [MIT](LICENSE).

---

<div align="center">
  Développé avec ❤️ pour l'éducation en Afrique centrale
</div>
