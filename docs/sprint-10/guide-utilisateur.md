# Guide Utilisateur (Base) - KELASI SCHOOL

## Profils cibles

- Direction / Administration
- Enseignant
- Comptable / Caisse
- Parent / Eleve (portails)

## 1. Connexion

1. Ouvrir l'application (`/login`)
2. Saisir email + mot de passe
3. Acceder au tableau de bord (ou portail role-specifique)

## 2. Tableau de bord - Actions rapides

La section `Actions rapides` affiche des boutons selon vos permissions.

- Eleves
- Classes
- Emploi du temps
- Evaluations
- Paiements (Caisse)
- Enseignants
- Rapports
- Parametrage

Si un bouton n'apparait pas, cela signifie que votre role ne dispose pas du droit correspondant.

## 3. Parametrage initial (Direction / Admin)

Ordre recommande:

1. `Parametrage > Etablissement`
2. `Annees scolaires` (activer une annee)
3. `Cycles`, `Niveaux`, `Classes`
4. `Salles`
5. `Matieres`, `Periodes`, `Types d'evaluation`
6. `Frais`, `Tarifications`

## 4. Gestion academique (Enseignants / Responsable pedagogique)

### Evaluations

1. Creer une evaluation (classe, matiere, periode, type)
2. Saisir les notes
3. Soumettre pour validation
4. Validation / verrouillage par role autorise

### Bulletins

1. Generer bulletin (periode ou annuel)
2. Verifier la previsualisation
3. Valider
4. Verrouiller

## 5. Finance (Comptable / Caisse)

### Frais et tarifications

1. Definir les frais (catalogue)
2. Definir les tarifications par annee/niveau/classe

### Factures et paiements

1. Creer / generer facture
2. Encaisser paiement (si autorise)
3. Consulter statut: emise / partielle / payee / annulee
4. Gerer la caisse (ouverture / fermeture) via `Paiements`

## 6. Rapports

- Accessible selon permissions `rapports.view` / `rapports.export`
- Filtrer par annee scolaire
- Export PDF/Excel selon habilitations

## 7. Bonnes pratiques (qualite & conformite)

- Ne pas partager les comptes
- Verifier l'annee scolaire active avant les operations
- Utiliser les workflows (soumission, validation, verrouillage)
- Eviter les modifications directes hors processus
- Signaler toute anomalie de donnees ou acces

## 8. Jeux d'essai disponibles (environnement de demo)

Le seed de demo inclut des cas financiers utiles pour recette:

- facture partiellement payee
- facture payee
- facture avec remise
- impaye en retard (QA)
- paiement annule (QA)
