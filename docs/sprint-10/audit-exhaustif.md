# Sprint 10 - Audit Exhaustif (Qualite, Securite, Conformite)

Date: 2026-02-25

## Objet

Audit technique et fonctionnel du socle KELASI-SCHOOL au regard du cahier des charges (RBAC, audit, qualite, tests, conformite, seed de demo).

## Synthese Executive

- Etat global: `Partiellement conforme`
- Forces:
  - RBAC granulaire (Spatie Permissions) largement applique dans les controleurs
  - Couverture fonctionnelle modulaire deja riche (academique, finance, EDT, portails, rapports)
  - Noyau de parametrage present (annees, classes, niveaux, matieres, frais, tarifications)
- Principaux ecarts:
  - Pas de policies modeles utilisees systematiquement (avant Sprint 10)
  - Audit de certaines actions critiques non uniforme
  - Couverture de tests tres faible
  - Documentation technique/utilisateur insuffisante
  - Exigences ISO/RGPD/continuite pas encore formalisees en procedures applicatives

## Livrables Sprint 10 (ce lot)

- `app/Policies/TenantPermissionPolicy.php`: socle policy tenant + permission
- `app/Providers/AppServiceProvider.php`: enregistrement des policies + `Gate::before` `super_admin`
- `app/Http/Controllers/RapportController.php`: autorisation explicite `rapports.view` / `rapports.export`
- `database/seeders/DemoDataSeeder.php`: seed de demo (finance + eleves + inscriptions)
- `database/seeders/QaFixturesSeeder.php`: jeux d'essai QA (retards / paiement annule)
- `tests/Feature/RapportsAuthorizationTest.php`
- `tests/Unit/TenantPermissionPolicyTest.php`
- Documentation Sprint 10 (`docs/sprint-10/*`)

## Couverture RBAC / Policies

### Constats

- Les controleurs utilisent majoritairement `authorize('permission.xxx')` (RBAC fonctionnel).
- Les policies modeles n'etaient pas centralisees.
- Risque: verification de tenant (etablissement) parfois codee a la main, parfois implicite.

### Ameliorations appliquees

- Ajout d'une policy generique `TenantPermissionPolicy` pour ressources multi-tenant:
  - verification permission (`view/create/edit/delete/manage`)
  - verification d'appartenance `etablissement_id` (directe ou via relations)
- Mapping central des modeles principaux dans `AppServiceProvider`
- `super_admin` force allow via `Gate::before`

### Reste a faire (prioritaire)

- Migrer progressivement les controleurs vers policies modeles (`authorize('view', $model)`)
- Ajouter policies specifiques pour regles metier fines:
  - notes apres soumission
  - annulation/remboursement finance avec separation des taches
  - validation/verrouillage bulletins/evaluations

## Audit & Traçabilite (CDC 4.3 / 17.5)

### Conforme / partiel

- Presence d'un domaine `Audit` et usage dans certains flux (ex: etablissement update)
- Permissions `audit.view` presentes

### Ecarts

- Journalisation non homogène sur toutes actions critiques exigees:
  - notes (modif apres soumission)
  - coefficients
  - bulletins (generation/validation/verrouillage)
  - paiements (annulation/remboursement)
  - utilisateurs/roles
- Justification obligatoire non appliquee partout

### Recommandation Sprint suivant

- Standardiser un service `AuditTrailService` + middleware/context (IP, user, module)
- Ajouter hooks d'audit sur workflows critiques finance/academique

## Conformite Securite / RGPD / ISO 27001

### Avancement

- RBAC granulaire: `Partiel -> Bon socle`
- Segregation multi-etablissement: `Partiel` (presente dans plusieurs requetes, a harmoniser)
- Principe du moindre privilege: `Partiel`
- Protection des mineurs / masquage portail: `A verifier module par module`

### Ecarts majeurs

- Pas de formalisation applicative visible pour:
  - retention des donnees
  - droit d'acces/rectification
  - journal des acces aux donnees sensibles
  - 2FA admin
  - politique mot de passe configurable
  - gestion des sauvegardes / restauration testee

## Qualite & Tests (CDC 18.5 / 19.3)

### Avant Sprint 10

- Tests minimalistes (`ExampleTest`)

### Apports Sprint 10

- Tests de securite/autorisation:
  - acces rapports (view/export)
  - policy tenant + permission

### Gaps restants

- Pas encore de suites end-to-end sur:
  - notes / workflow validation
  - bulletins / QR verification
  - finance (encaissement, annulation, remboursement)
  - EDT anti-conflits

## Seed demo + Jeux d'essai (CDC 19.2 / recette finance)

### Apports Sprint 10

- `DemoDataSeeder`:
  - frais + tarifications
  - eleves + inscriptions
  - factures `partielle`, `payee`, `emise` (avec remise)
  - paiement valide
- `QaFixturesSeeder`:
  - facture en retard
  - paiement annule (historise)

### Cas de recette couverts par fixtures

- Facture 100000 + paiement 40000 => `partielle`
- Facture 100000 + paiement 100000 => `payee`
- Facture 100000 + remise 10% => `montant_du = 90000`
- Impaye en retard
- Paiement annule (statut historise)

## Matrice de conformite (extrait)

- 4.2 RBAC: `Partiellement conforme` (permissions ok, policies en cours)
- 4.3 Audit: `Partiellement conforme`
- 6 Module parametrage unifie: `Partiellement conforme`
- 10 EDT intelligent: `Partiellement conforme` (module present, audit/anti-conflits a renforcer/valider par tests)
- 11 Evaluations & calculs: `Partiellement conforme` (workflow present, tests/audit incomplets)
- 12 Bulletin norme: `Partiellement conforme` (workflow present, validation exhaustive a renforcer)
- 13 Finance avancee: `Partiellement conforme` (socle present, controles/audit/recettes a completer)
- 16 Reporting & analytics: `Partiellement conforme` (rapports + dashboard presents, securisation renforcee ce sprint)
- 17 Securite & conformite: `Partiellement conforme`
- 18 Qualite & maintenabilite: `En progression` (tests/docs ajoutes)

## Plan recommande (Sprint 10.1 -> 10.3)

1. Migrer 100% des acces sensibles vers policies modeles + checks tenant centralises.
2. Industrialiser l'audit (service unique + events/listeners).
3. Ajouter campagnes de tests fonctionnels priorites:
   - finance critique
   - notes/validation/verrouillage
   - bulletins/verification
   - permissions par role
4. Formaliser procedures de conformite:
   - retention
   - sauvegardes
   - gestion incidents
   - guide RGPD mineurs
