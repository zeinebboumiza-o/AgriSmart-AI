# Module « Suivi de la santé des cultures »

Entités **Observation** et **Conseil**, liées par une jointure **Observation (1,N) Conseil**.

| Entité | Attributs | Table |
|---|---|---|
| Observation | idObservation (PK), dateObservation, description, photo, symptomes, statut, idParcelleCulture (FK), idUtilisateur (FK) | `observations` |
| Conseil | idConseil (PK), contenu, dateConseil, typeConseil, idObservation (FK), idUtilisateur (FK) + retour : applique, efficacite, commentaireRetour, dateRetour | `conseils` |

Relations : ParcelleCulture (1,N) Observation · Utilisateur (1,N) Observation · Observation (1,N) Conseil · Utilisateur (1,N) Conseil.
L'ancienne table `conseils` (liée à `diagnostics`) est remplacée.

## Installation

- **Base neuve** : `schema.sql`, puis `seed.sql` (les tables du module sont déjà dans `schema.sql`).
- **Base existante** : exécuter `database/upgrade_sante.sql` (rejouable).
- **Démo** : `database/seed_demo_sante.sql` (3 parcelles, 4 cultures, 7 observations, 6 conseils ; les dates sont relatives au jour d'import).

Le module des parcelles (M2) n'ayant pas encore d'interface, les cultures en place sur les parcelles viennent de ce fichier de démo.

## Architecture (MVC, POO, PDO, comme dans le cours)

| Couche | Fichiers |
|---|---|
| Modèles (entités : attributs privés, constructeur, getters/setters, aucun SQL) | `models/Observation.php`, `models/Conseil.php` |
| Connexion (Singleton, comme dans le cours) | `config/config.php` : classe `config`, méthode `config::getConnexion()` ; paramètres dans `config/parametres.php` |
| Contrôleurs (nommés comme `PersonneC` du cours ; CRUD PDO : `prepare` / `bindValue` / `execute`, `try/catch`) | `controllers/ObservationC.php`, `controllers/ConseilC.php` |
| Vues (aucun appel PDO) | `views/observations/*`, `views/conseils/*`, `views/admin/observations.php`, `views/admin/observation.php`, `views/admin/sante_stats.php` |
| Validation JS | `public/assets/js/sante.js` (+ contrôle générique `app.js`) |
| Routes | `routes/routes.php` (section « Suivi de la santé des cultures ») |

Méthodes CRUD (nommées comme dans le cours) :
- `ObservationC` : `listeObservations()`, `recupererObservation($id)`, `ajouterObservation(Observation $o)`, `modifierObservation(Observation $o, $id)`, `supprimerObservation($id)`
- `ConseilC` : `listeConseils($idObservation)`, `recupererConseil($id)`, `ajouterConseil(Conseil $c)`, `modifierConseil(Conseil $c, $id)`, `supprimerConseil($id)`, `enregistrerRetour(Conseil $c, $id)`

## Qui fait quoi

| Espace | Rôle | Fonctions | Routes |
|---|---|---|---|
| Front Office | Agriculteur | CRUD de **ses** observations, consultation des conseils, retour sur un conseil | `observations`, `observation_show`, `observation_create`, `observation_edit`, `observation_delete`, `conseil_retour` |
| Espace expert | Expert | Lecture de toutes les observations, CRUD de **ses** conseils, statistiques personnelles | `expert_observations`, `expert_observation`, `conseil_create`, `conseil_edit`, `conseil_delete`, `expert_efficacite` |
| Back Office | Admin | CRUD complet : créer, consulter (jointure), modifier, supprimer les observations et les conseils ; filtres ; statistiques | `admin_observations`, `admin_observation`, `admin_observation_create`, `admin_observation_edit`, `admin_observation_delete`, `admin_conseil_create`, `admin_conseil_edit`, `admin_conseil_delete`, `admin_sante_stats` |

## Règles métier

| # | Règle | Contrôle |
|---|---|---|
| R1 | L'agriculteur ne voit et ne modifie que **ses** observations, sur **ses** cultures (sinon 404) | PHP |
| R2 | Pas d'observation sur une culture récoltée ou abandonnée | PHP |
| R3 | Date ni dans le futur, ni avant le semis | JS + PHP |
| R4 | Description de 10 à 1000 caractères, au moins un symptôme de la liste fixe | JS + PHP |
| R5 | Photo facultative : JPG / PNG / WEBP, 2 Mo max, vrai type vérifié, nom aléatoire, accès contrôlé | JS + PHP |
| R6 | Le statut n'est jamais choisi par l'agriculteur | PHP |
| R7 | Modification et suppression seulement tant qu'aucun conseil n'a été donné | PHP |
| R8 | Une seule observation par culture et par jour | PHP + BD (clé unique) |
| R9 | Seul un expert actif donne un conseil ; l'admin peut supprimer un conseil | PHP |
| R10 | Pas de conseil sur une observation résolue | PHP |
| R11 | `dateConseil` automatique, jamais avant l'observation | PHP |
| R12 | Contenu de 20 à 2000 caractères, type de conseil dans la liste fixe | JS + PHP |
| R13 | Un expert ne peut pas avoir deux conseils **sans retour** sur la même observation | PHP |
| R14 | L'expert ne modifie ou ne supprime que ses conseils, et seulement avant le retour | PHP |
| R15 | Un nouveau conseil notifie l'agriculteur et fait passer l'observation en « conseillée » | PHP |

**Cycle de vie** (`ObservationC::recalculerStatut()`, appelé après chaque changement de conseil) :

```
ouverte ──(1er conseil)──> conseillée ──(retour « efficace »)──> résolue
   ^                            │
   └──(retour « inefficace » : réouverture + notification à l'expert)
```

## Métier avancé : suivi de l'efficacité des conseils

- Retour par l'agriculteur propriétaire uniquement, **une seule fois** par conseil, au plus tôt **3 jours** après le conseil.
- Choix : appliqué ou non ; si appliqué : efficace, partiel ou inefficace (commentaire obligatoire si inefficace).
- Effets : « efficace » → observation résolue ; « inefficace » → observation rouverte et expert notifié.
- **Taux d'efficacité** = conseils efficaces / conseils appliqués (un conseil non appliqué ne dit rien de sa qualité : il est exclu). Calculé par expert et par type de conseil, affiché à l'agriculteur à côté de chaque conseil.
- **Badge « conseil éprouvé »** : un même type de conseil efficace au moins 3 fois sur une même culture.

## Démonstration conseillée (séance notée)

1. **Agriculteur** (`karim@agrismart.local`) → *Santé des cultures* : liste, filtres, détail.
2. *Nouvelle observation* : envoyer le formulaire vide (validation JS), puis une date future ou une description trop courte (validation PHP), puis une observation valide avec photo.
3. **Expert** (`specialiste@agrismart.local`) → *Observations des cultures* : conseiller la nouvelle observation, essayer un 2e conseil (R13), modifier le conseil.
4. **Agriculteur** : l'observation n'est plus modifiable (R7). Sur l'observation « Olivier, insectes », répondre « inefficace » : elle est rouverte.
5. **Expert** : *Efficacité de mes conseils* (taux, badge « Traitement · Tomate »).
6. **Admin** (`admin@agrismart.local`) → *Santé des cultures* (jointure, filtres, modération) et *Efficacité des conseils*.

## Tests

`bash tests/run_tests_sante.sh` : CRUD des deux entités, validation, règles R1 à R15, métier avancé, cloisonnement des espaces.

## Commits proposés (Git) et cartes du Project Board

```bash
git add database/upgrade_sante.sql database/schema.sql database/seed_demo_sante.sql
git commit -m "feat(sante): tables observations et conseils (remplace l'ancienne table conseils) + données de démo"

git add models/Observation.php models/Conseil.php
git commit -m "feat(sante): entités Observation et Conseil (POO : attributs privés, getters/setters)"

git add controllers/ObservationC.php routes/routes.php
git commit -m "feat(sante): CRUD des observations avec PDO + règles métier R1 à R8"

git add controllers/ConseilC.php
git commit -m "feat(sante): CRUD des conseils + règles R9 à R15 + cycle de vie de l'observation"

git add views/observations views/conseils views/admin/observations.php views/admin/observation.php views/admin/sante_stats.php views/partials/nav.php views/layouts/app.php core/helpers.php core/BaseController.php public/assets/css/app.css uploads/observations/.htaccess
git commit -m "feat(sante): vues Front Office, espace expert et Back Office"

git add public/assets/js/sante.js
git commit -m "feat(sante): validation JavaScript des formulaires (dates, symptômes, photo, retour)"

git add tests/run_tests_sante.sh docs/MODULE_SANTE.md README.md
git commit -m "test(sante): tests du module + documentation"
```

Cartes suggérées pour le Project Board : *Base de données du module* · *CRUD Observation* · *CRUD Conseil* · *Validation JS/PHP* · *Règles métier R1-R15* · *Back Office santé* · *Métier avancé : efficacité des conseils* · *Tests et documentation*.
