# Manuel Utilisateur — École Kelasi

**Version :** 1.0
**Application :** Système de Gestion Scolaire Kelasi
**Public cible :** Administrateurs, Direction, Enseignants, Secrétariat, Comptables, Parents, Élèves

---

## Table des matières

1. [Présentation générale](#1-présentation-générale)
2. [Connexion et accès](#2-connexion-et-accès)
3. [Portail Élève](#3-portail-élève)
4. [Portail Parent](#4-portail-parent)
5. [Portail Enseignant](#5-portail-enseignant)
6. [Gestion académique (Direction / Secrétariat)](#6-gestion-académique)
7. [Gestion financière (Comptable)](#7-gestion-financière)
8. [Documents administratifs](#8-documents-administratifs)
9. [Emploi du temps](#9-emploi-du-temps)
10. [Paramétrage (Super Admin / Direction)](#10-paramétrage)
11. [Notifications](#11-notifications)
12. [Rapports](#12-rapports)
13. [Comptes de démonstration](#13-comptes-de-démonstration)
14. [Questions fréquentes (FAQ)](#14-faq)

---

## 1. Présentation générale

Kelasi est une plateforme numérique de gestion scolaire couvrant :

| Module | Fonctionnalités principales |
|--------|-----------------------------|
| **Académique** | Inscriptions, évaluations, notes, bulletins |
| **Portails** | Espace personnel pour élèves, parents et enseignants |
| **Finance** | Facturation, paiements, gestion de caisse |
| **Documents** | Billets de mouvement, attestations, QR code de vérification |
| **Emploi du temps** | Planification hebdomadaire par classe |
| **Paramétrage** | Configuration de l'établissement, cycles, niveaux, matières |

### Rôles disponibles

| Rôle | Accès principal |
|------|----------------|
| `super_admin` | Accès total — paramétrage, utilisateurs, toutes les données |
| `direction` | Gestion académique, bulletins, emploi du temps, rapports |
| `secretariat` | Élèves, parents, inscriptions, documents |
| `comptable` | Facturation, paiements, caisse |
| `enseignant` | Portail enseignant — saisie notes, EDT, liste élèves |
| `surveillant_general` | Absences et incidents disciplinaires |
| `parent` | Portail parent — suivi de ses enfants |
| `eleve` | Portail élève — consultation de ses propres données |

---

## 2. Connexion et accès

### Se connecter

1. Ouvrir l'application dans un navigateur
2. Saisir votre **adresse e-mail** et votre **mot de passe**
3. Cliquer sur **Se connecter**

> Après connexion, vous êtes redirigé(e) automatiquement vers l'espace correspondant à votre rôle.

### Se déconnecter

Cliquer sur votre avatar en haut à droite → **Déconnexion**.

### Mot de passe oublié

Contacter l'administrateur système pour réinitialisation.

---

## 3. Portail Élève

> **Accès :** Utilisateurs avec le rôle `eleve`
> **URL :** `/portail/eleve`

### 3.1 Tableau de bord

La page d'accueil affiche :

- **Carte de bienvenue** avec nom, classe et année scolaire active
- **Statistiques rapides** : moyenne générale du dernier bulletin, nombre d'absences du mois
- **Dernier bulletin validé** : aperçu avec bouton pour le consulter
- **Factures en cours** : montant dû, statut (payée / partielle / en retard)

### 3.2 Mes notes

**Navigation :** Menu → *Mes notes*
**URL :** `/portail/eleve/notes`

Affiche toutes les notes par **période** (Trimestre 1, 2, 3) :

| Colonne | Description |
|---------|-------------|
| Matière | Libellé de la matière |
| Évaluation | Nom et type (Devoir, Composition…) |
| Date | Date de l'évaluation |
| Note | Valeur obtenue sur le barème |
| /20 | Note ramenée sur 20 |
| Appréciation | Commentaire de l'enseignant |

> **Code couleur :** vert = note ≥ 10/20 ; rouge = note < 10/20 ; gris = absent(e) / excusé(e)

### 3.3 Emploi du temps

**Navigation :** Menu → *Emploi du temps*
**URL :** `/portail/eleve/edt`

Grille hebdomadaire (lundi → samedi) avec :
- Horaires en colonne
- Matière, enseignant et salle pour chaque séance

> L'emploi du temps n'affiche que les séances **publiées** par la direction.

### 3.4 Mes absences

**Navigation :** Menu → *Mes absences*
**URL :** `/portail/eleve/absences`

**Statistiques en haut de page :**
- Total absences de l'année
- Absences justifiées
- Absences injustifiées
- Retards

**Tableau détaillé :**

| Colonne | Description |
|---------|-------------|
| Date | Date de l'absence ou du retard |
| Type | Absence / Retard |
| Motif | Raison (si renseignée) |
| Justifiée | Oui / Non |

### 3.5 Mes documents

**Navigation :** Menu → *Mes documents*
**URL :** `/portail/eleve/documents`

Liste les documents administratifs disponibles (statut **validé** ou **imprimé**) :
- Billets de mouvement
- Attestations d'inscription

Chaque document affiche : type, date, statut et un bouton **Télécharger PDF**.

---

## 4. Portail Parent

> **Accès :** Utilisateurs avec le rôle `parent`
> **URL :** `/portail/parent`

### 4.1 Tableau de bord

La page d'accueil affiche :

- Liste de tous les **enfants liés** avec l'option `peut_consulter = true`
- Pour chaque enfant : nom, classe, dernière moyenne, absences du mois
- Boutons d'accès rapide : **Notes**, **EDT**, **Absences**, **Documents**

> Si un enfant n'apparaît pas, contacter l'établissement pour vérifier le lien parent-élève.

### 4.2 Notes d'un enfant

**URL :** `/portail/parent/enfant/{id}/notes`

Identique à la vue [Mes notes](#32-mes-notes) de l'élève, avec en plus un **fil d'Ariane** indiquant le nom de l'enfant.

### 4.3 Emploi du temps d'un enfant

**URL :** `/portail/parent/enfant/{id}/edt`

Grille hebdomadaire de la classe de l'enfant.

### 4.4 Absences d'un enfant

**URL :** `/portail/parent/enfant/{id}/absences`

Même affichage que [Mes absences](#34-mes-absences), incluant statistiques et tableau.

### 4.5 Documents d'un enfant

**URL :** `/portail/parent/enfant/{id}/documents`

Documents administratifs disponibles pour l'enfant.

### Sécurité — Cloisonnement

Le portail parent applique un contrôle strict :
- Un parent ne peut **consulter que ses propres enfants** (ceux liés par le pivot `peut_consulter = true`)
- Toute tentative d'accéder aux données d'un autre élève retourne une erreur **403 Accès refusé**

---

## 5. Portail Enseignant

> **Accès :** Utilisateurs avec le rôle `enseignant`
> **URL :** `/portail/enseignant`

### 5.1 Tableau de bord

La page d'accueil affiche :

- **Statistiques** : nombre de classes affectées, nombre total d'élèves
- **Mes affectations** : liste des classes et matières pour l'année active (clic → liste des élèves)
- **Évaluations en attente** : évaluations au statut *Brouillon* ou *Soumis* (clic → saisie des notes)

### 5.2 Mon emploi du temps

**Navigation :** Menu → *Mon emploi du temps*
**URL :** `/portail/enseignant/edt`

Grille hebdomadaire filtrée sur **les séances de cet enseignant** uniquement. Affiche : classe, matière, salle, horaire.

### 5.3 Liste des élèves d'une classe

**URL :** `/portail/enseignant/classe/{id}/eleves`

Accessible depuis le tableau de bord en cliquant sur une affectation.

Affiche pour chaque élève :
- Photo (ou initiales)
- Nom et prénom
- Matricule
- Nombre d'absences du mois en cours

> L'accès est limité aux classes pour lesquelles l'enseignant a une **affectation active**.

### 5.4 Saisie des notes (inline)

**URL :** `/portail/enseignant/evaluation/{id}/notes`

Interface de saisie directe sur le tableau :

| Colonne | Action |
|---------|--------|
| **#** | Numéro d'ordre |
| **Élève** | Nom et photo |
| **Note /barème** | Champ numérique (0 → barème, pas de 0,5) |
| **Absence** | Menu déroulant : — / Absent / Excusé / N.E. |
| **Appréciation** | Texte libre (max 500 caractères) |

**Règles de saisie :**
- Saisir une absence efface automatiquement la note
- Saisir une note efface automatiquement le code absence
- La **moyenne de la classe** est calculée en temps réel sous le tableau

**Actions disponibles :**
- **Enregistrer les notes** → sauvegarde immédiate en base de données
- **Annuler** → retour au tableau de bord sans sauvegarder

> La saisie est **désactivée** si l'évaluation est au statut *Soumis*, *Validé* ou *Verrouillé*. Seul le statut **Brouillon** autorise la modification.

### Sécurité — Cloisonnement

- Un enseignant ne peut accéder qu'aux **classes pour lesquelles il a une affectation** dans l'année scolaire active
- Accéder à une classe ou évaluation d'un autre enseignant retourne **403 Accès refusé**

---

## 6. Gestion académique

> **Accès :** `direction`, `secretariat`, `super_admin`

### 6.1 Gestion des élèves

**Navigation :** Menu → *Élèves*

#### Créer un élève
1. Cliquer sur **Nouvel élève**
2. Remplir : Nom, Prénom, Sexe, Date de naissance, Lieu de naissance, Adresse
3. Cliquer sur **Enregistrer**

#### Inscrire un élève dans une classe
1. Ouvrir la fiche de l'élève
2. Onglet **Inscriptions** → **Nouvelle inscription**
3. Sélectionner : Classe, Année scolaire, Date d'inscription
4. Cliquer sur **Inscrire**

#### Lier un parent à un élève
1. Ouvrir la fiche de l'élève
2. Onglet **Parents** → **Ajouter un parent**
3. Rechercher ou créer le parent
4. Définir : lien de parenté, principal (oui/non), peut consulter (oui/non)

#### Créer un compte utilisateur pour un élève
1. Ouvrir la fiche de l'élève
2. Cliquer sur **Créer un compte**
3. L'élève reçoit ses identifiants et peut accéder au portail élève

### 6.2 Gestion des parents

**Navigation :** Menu → *Parents & Tuteurs*

- Créer, modifier, supprimer des profils parents
- Créer un compte utilisateur pour un parent (**Créer un compte**)

### 6.3 Gestion des enseignants

**Navigation :** Menu → *Enseignants*

#### Créer un enseignant
1. Cliquer sur **Nouvel enseignant**
2. Remplir : Nom, Prénom, E-mail, Spécialité, Diplôme, Type de contrat
3. Cliquer sur **Enregistrer**

#### Affecter un enseignant à une classe
1. Ouvrir la fiche de l'enseignant
2. Onglet **Affectations** → **Ajouter une affectation**
3. Sélectionner : Classe, Matière, Année scolaire
4. Cliquer sur **Affecter**

### 6.4 Évaluations

**Navigation :** Menu → *Évaluations*

#### Créer une évaluation
1. Cliquer sur **Nouvelle évaluation**
2. Remplir : Classe, Matière, Période, Type, Libellé, Date, Barème
3. Cliquer sur **Créer** (statut initial : **Brouillon**)

#### Cycle de vie d'une évaluation

```
Brouillon → Soumis → Validé → Verrouillé
```

| Statut | Description | Actions possibles |
|--------|-------------|-------------------|
| **Brouillon** | En cours de préparation | Modifier, saisir notes, Soumettre |
| **Soumis** | En attente de validation | Valider, renvoyer en brouillon |
| **Validé** | Approuvé par la direction | Verrouiller |
| **Verrouillé** | Archivé — non modifiable | Aucune |

#### Saisir les notes (interface admin)
1. Ouvrir l'évaluation
2. Cliquer sur **Saisir les notes**
3. Remplir le tableau : note ou code absence pour chaque élève
4. Cliquer sur **Enregistrer**

### 6.5 Bulletins

**Navigation :** Menu → *Bulletins*

#### Générer les bulletins d'une période
1. Cliquer sur **Générer les bulletins**
2. Sélectionner : Classe, Période
3. Cliquer sur **Générer** — les bulletins sont créés avec les moyennes calculées automatiquement

#### Cycle de vie d'un bulletin

```
Généré → Validé → Verrouillé
```

#### Valider un bulletin
1. Ouvrir le bulletin
2. Ajouter/modifier l'**appréciation générale** si nécessaire
3. Cliquer sur **Valider**

#### Télécharger un bulletin PDF
1. Ouvrir le bulletin
2. Cliquer sur **Télécharger PDF**

> Les bulletins incluent un **QR code de vérification** permettant à quiconque d'authentifier le document en scannant le code.

#### Vérification publique d'un bulletin
URL publique : `/verification/{code}` — aucune connexion requise.

### 6.6 Absences

**Navigation :** Menu → *Absences*

#### Saisir une absence
1. Cliquer sur **Saisir une absence**
2. Sélectionner : Classe, Élève, Date, Type (Absence/Retard)
3. Remplir le motif (facultatif)
4. Cliquer sur **Enregistrer**

#### Justifier une absence
1. Dans la liste, trouver l'absence
2. Cliquer sur **Justifier**
3. Confirmer

### 6.7 Incidents disciplinaires

**Navigation :** Menu → *Discipline*

1. Cliquer sur **Signaler un incident**
2. Remplir : Classe, Élève, Date, Description, Gravité (faible/moyen/grave), Mesure prise
3. Activer **Parent notifié** si applicable
4. Cliquer sur **Enregistrer**

---

## 7. Gestion financière

> **Accès :** `comptable`, `direction`, `super_admin`

### 7.1 Facturation

**Navigation :** Menu → *Facturation*

#### Créer une facture manuellement
1. Cliquer sur **Nouvelle facture**
2. Sélectionner : Élève, Type de frais, Montant, Date d'échéance
3. Cliquer sur **Créer**

#### Générer des factures en lot
1. Cliquer sur **Générer en lot**
2. Sélectionner : Type de frais, Classe ou Niveau, Année scolaire
3. Cliquer sur **Générer** — les factures sont créées pour tous les élèves sélectionnés

#### Statuts de facturation

| Statut | Description |
|--------|-------------|
| **Émise** | Facture créée, aucun paiement |
| **Partielle** | Paiement partiel effectué |
| **Payée** | Soldée intégralement |
| **Annulée** | Facture annulée |

#### Encaisser un paiement
1. Ouvrir la facture
2. Cliquer sur **Enregistrer un paiement**
3. Remplir : Montant, Mode de paiement (Cash / Mobile Money / Virement), Date
4. Cliquer sur **Encaisser**

> Un **reçu PDF** est généré automatiquement pour chaque paiement.

#### Télécharger une facture ou un reçu
- **Facture PDF** : Bouton *Télécharger PDF* sur la fiche facture
- **Reçu de paiement** : Bouton *Reçu* dans la liste des paiements de la facture

### 7.2 Gestion de caisse

**Navigation :** Menu → *Caisse*

#### Ouvrir la caisse
1. Cliquer sur **Ouvrir la caisse**
2. Saisir le **montant d'ouverture** (fonds de caisse du matin)
3. Cliquer sur **Ouvrir**

#### Fermer la caisse
1. Cliquer sur **Fermer la caisse**
2. Vérifier le solde calculé automatiquement
3. Cliquer sur **Fermer et valider**

> Une seule caisse peut être **ouverte** à la fois par établissement.

#### Consulter un rapport de caisse
1. Dans l'historique des sessions, cliquer sur une session fermée
2. Cliquer sur **Voir le rapport** pour télécharger le PDF

---

## 8. Documents administratifs

> **Accès :** `secretariat`, `direction`, `super_admin`
> **Navigation :** Menu → *Administration*

### 8.1 Billets de mouvement

**URL :** `/documents/billets`

Un billet de mouvement autorise l'absence temporaire d'un élève (sortie anticipée, déplacement...).

#### Créer un billet
1. Cliquer sur **Nouveau billet**
2. Sélectionner : Classe, Élève
3. Remplir : Motif, Date et heure de sortie, Date et heure de retour prévue
4. Cliquer sur **Créer**

#### Valider et imprimer
1. Trouver le billet dans la liste
2. Cliquer sur **Valider**
3. Cliquer sur **Télécharger PDF** — le document inclut un **QR code** d'authenticité

### 8.2 Attestations d'inscription

**URL :** `/documents/attestations-inscription`

Document certifiant qu'un élève est bien inscrit dans l'établissement.

1. Cliquer sur **Nouvelle attestation**
2. Sélectionner l'élève et l'année scolaire
3. **Valider** → **Télécharger PDF**

### 8.3 Attestations d'emploi

**URL :** `/documents/attestations-emploi`

Document certifiant qu'un enseignant est employé par l'établissement.

1. Cliquer sur **Nouvelle attestation**
2. Sélectionner l'enseignant
3. **Valider** → **Télécharger PDF**

### 8.4 Vérification publique d'un document

Tout document officiel (bulletin, billet, attestation) inclut un **QR code** que toute personne peut scanner pour accéder à la page de vérification.

**URL publique :** `/verify/doc/{uid}` *(aucune connexion requise)*

La page affiche : type de document, nom de l'élève/personne, date de délivrance, statut de validité.

---

## 9. Emploi du temps

> **Accès :** `direction`, `super_admin` pour la gestion ; `enseignant` et `eleve` pour la consultation
> **Navigation :** Menu → *Emplois du temps*

### 9.1 Interface de gestion

La grille affiche la semaine (lundi → samedi) avec les créneaux horaires en lignes et les classes en colonnes.

#### Ajouter une séance
1. Cliquer sur une cellule vide dans la grille
2. Sélectionner : Classe, Matière, Enseignant, Salle
3. Cliquer sur **Ajouter**

#### Modifier une séance
1. Cliquer sur la séance dans la grille
2. Modifier les paramètres
3. Cliquer sur **Mettre à jour**

#### Supprimer une séance
1. Cliquer sur la séance
2. Cliquer sur **Supprimer**

### 9.2 Publier l'emploi du temps

Tant que l'EDT n'est pas publié, les **portails élève, parent et enseignant** n'y ont pas accès.

1. Vérifier que l'EDT est complet
2. Cliquer sur **Publier**

> Après publication, l'EDT est visible par tous les utilisateurs concernés.

#### Revenir en brouillon
Cliquer sur **Revenir en brouillon** pour modifier l'EDT après publication.

### 9.3 Dupliquer un emploi du temps
Pour éviter de recréer l'EDT chaque semaine :
1. Cliquer sur **Dupliquer**
2. Sélectionner la semaine de référence
3. Confirmer

### 9.4 Exporter en PDF
Cliquer sur **Télécharger PDF** pour obtenir l'EDT en format imprimable.

---

## 10. Paramétrage

> **Accès :** `super_admin`, `direction`
> **Navigation :** Menu → *Paramètres*

### 10.1 Informations de l'établissement

**URL :** `/parametrage/etablissement`

- Nom, adresse, téléphone, e-mail, logo
- Cliquer sur **Enregistrer** pour sauvegarder

### 10.2 Années scolaires

**URL :** `/parametrage/annees-scolaires`

| Action | Description |
|--------|-------------|
| **Créer** | Définir le libellé, le code, les dates de début/fin |
| **Activer** | Définir l'année courante (une seule active à la fois) |
| **Clôturer** | Archiver une année terminée |

> ⚠️ Activer une nouvelle année ne supprime pas les données de l'année précédente.

### 10.3 Structure pédagogique

| Module | URL | Description |
|--------|-----|-------------|
| Cycles | `/parametrage/cycles` | Ex. : Primaire, Secondaire |
| Niveaux | `/parametrage/niveaux` | Ex. : 6e, 5e, 4e… |
| Classes | `/parametrage/classes` | Ex. : 6e A, 6e B… Lié à un niveau et à un prof principal |
| Salles | `/parametrage/salles` | Salles de classe et leurs capacités |

### 10.4 Paramètres académiques

| Module | URL | Description |
|--------|-----|-------------|
| Matières | `/parametrage/matieres` | Code, libellé, cycle, couleur |
| Coefficients | Via la fiche matière | Coefficient par niveau et année |
| Périodes | `/parametrage/periodes` | Trimestres/semestres — activer la période courante |
| Types d'évaluation | `/parametrage/types-evaluation` | Devoir, Composition, Contrôle… + poids |
| Créneaux horaires | `/parametrage/creneaux` | Plages horaires de la journée (EDT) |

### 10.5 Frais scolaires

| Module | URL | Description |
|--------|-----|-------------|
| Frais | `/parametrage/frais` | Types de frais : inscription, scolarité… |
| Tarifications | `/parametrage/tarifications` | Montants par niveau et par année scolaire |

---

## 11. Notifications

> **Accès :** Tous les utilisateurs connectés
> **Navigation :** Icône cloche en haut à droite

### Consulter les notifications

**URL :** `/notifications`

Liste toutes les notifications reçues, avec :
- Titre et message
- Date d'envoi
- Statut : **Lu** / **Non lu**

### Marquer comme lu

- **Une notification** : cliquer sur la notification
- **Toutes** : bouton **Tout marquer comme lu**

---

## 12. Rapports

> **Accès :** `direction`, `super_admin`, `comptable`
> **Navigation :** Menu → *Rapports*

L'espace rapports permet d'obtenir des synthèses sur :

- **Résultats académiques** : moyennes par classe, taux de réussite, distribution des notes
- **Présences** : taux d'absences par classe et par période
- **Finance** : recettes par type de frais, taux de recouvrement, soldes impayés

### Exporter

- **Excel** : bouton *Exporter Excel* — fichier `.xlsx` prêt pour analyse
- **PDF** : bouton *Exporter PDF* — rapport imprimable

---

## 13. Comptes de démonstration

Les comptes suivants sont disponibles dans l'environnement de test :

### Comptes d'administration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Super Admin | `admin@kelasi.school` | `password` |
| Direction | `direction@kelasi.school` | `password` |
| Comptable | `comptable@kelasi.school` | `password` |
| Enseignant | `prof@kelasi.school` | `password` |
| Secrétariat | `secretariat@kelasi.school` | `password` |

### Comptes portails démo

| Portail | E-mail | Mot de passe | Scénario |
|---------|--------|--------------|---------|
| Élève | `eleve.demo@school.test` | `Password123!` | Inscrit en 6e A, notes T1, 4 absences, bulletin |
| Parent | `parent.demo@school.test` | `Password123!` | 2 enfants : Pierre (6e A) et Marie (5e A) |
| Enseignant | `enseignant.demo@school.test` | `Password123!` | 3 classes MATH, évaluations brouillon à saisir |

---

## 14. FAQ

### L'application affiche « 403 Accès refusé »

Vous tentez d'accéder à une page pour laquelle votre rôle n'est pas autorisé. Exemples :
- Un parent essaie de voir les notes d'un élève qui n'est pas son enfant
- Un enseignant essaie d'accéder à une classe sans affectation
- Un élève essaie d'accéder au portail parent

**Solution :** Utiliser le menu de navigation de votre portail ou contacter l'administrateur.

---

### L'emploi du temps est vide dans le portail

L'EDT n'a pas encore été **publié** par la direction.
**Solution :** Contacter la direction pour qu'elle publie l'emploi du temps.

---

### Je ne vois pas mes enfants dans le portail parent

Le lien parent-enfant n'est pas encore configuré, ou l'option **peut consulter** n'est pas activée.
**Solution :** Contacter le secrétariat de l'établissement.

---

### La saisie des notes est grisée (portail enseignant)

L'évaluation n'est plus au statut **Brouillon**. Une évaluation soumise, validée ou verrouillée ne peut plus être modifiée.
**Solution :** Contacter la direction pour demander un retour en brouillon si nécessaire.

---

### Le bulletin n'apparaît pas dans le portail élève

Les bulletins apparaissent uniquement s'ils sont au statut **Validé** ou **Verrouillé**.
**Solution :** Contacter la direction pour finaliser la validation du bulletin.

---

### Comment vérifier l'authenticité d'un document ?

Chaque document officiel (bulletin, attestation, billet) comporte un **QR code**. Il suffit de :
1. Scanner le QR code avec un smartphone
2. La page de vérification s'ouvre automatiquement
3. Les informations du document s'affichent avec son statut de validité

---

### Comment réinitialiser les données de démonstration ?

*(Réservé aux administrateurs techniques)*

```bash
php artisan migrate:fresh --seed
```

Cette commande réinitialise entièrement la base de données et recrée toutes les données de démonstration.

---

*Manuel généré pour École Kelasi — Système de Gestion Scolaire v1.0*
