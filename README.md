# AgriSmart AI (AgriSmartAI_FINAL)

Plateforme de gestion agricole intelligente : projet Technologies Web 2A, équipe KEY UNIT.
Cahier des charges complet : `CAHIER_DES_CHARGES.md`.

## Installation (XAMPP)
1. Copier le dossier `AgriSmartAI_FINAL` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. phpMyAdmin > onglet **SQL** : exécuter `models/sql/schema.sql`, puis `models/sql/seed.sql`.
   (Optionnel, pour tester la pagination : `models/sql/seed_demo_users.sql` ajoute 30 comptes de démo.)
   (Optionnel : `models/sql/seed_demo_roles.sql` ajoute 2 exploitations à « karim » et le profil du spécialiste.)
   **Base déjà installée avant cette mise à jour ?** Exécuter seulement `models/sql/upgrade_roles.sql` (idempotent).
   **Module Observations & Conseils** : base existante → `models/sql/upgrade_observations.sql` ; données de démo → `seed_demo_roles.sql` puis `seed_demo_observations.sql`.
4. Ouvrir http://localhost/AgriSmartAI_FINAL/index.php
   (si MySQL a un mot de passe : le renseigner dans `models/config.php`).

## Comptes de démonstration (mot de passe : `AgriSmart@2026`)
| Rôle | E-mail |
|---|---|
| Administrateur | admin@agrismart.local |
| Spécialiste | specialiste@agrismart.local |
| Agriculteur | karim@agrismart.local |
À changer avant toute mise en ligne.

## Tests
- `bash controllers/tests/run_tests.sh` : 34 contrôles (authentification, rôles, CSRF, injection SQL, XSS, sessions, reset de mot de passe, anti brute-force).
- `bash controllers/tests/run_tests_m1.sh` : 68 contrôles de la gestion des utilisateurs (CRUD, profil, recherche, pagination, activation, garde-fous).
- `bash controllers/tests/run_tests_roles.sh` : 72 contrôles des fonctions agriculteur et spécialiste (accès par rôle, CRUD exploitations, anti-IDOR, notifications, annuaire, profil pro, données agricoles).
- `bash controllers/tests/run_tests_observations.sh` : 70 contrôles des observations et conseils (CRUD, saisie, règles métiers, accès). Charger d'abord les deux fichiers de démo.
Prérequis PHP : 8.1+ avec `pdo_mysql`.

## Avancement
Socle MVC + sécurité + authentification + 3 espaces + site public : **terminés et testés**.
**Membre 1, Gestion des utilisateurs : terminé et testé** (5 tâches) :

| # | Tâche | Où |
|---|---|---|
| 1 | CRUD utilisateurs (admin) : créer, consulter, modifier, supprimer | `UserController` : `user_create`, `user_show`, `user_edit`, `user_delete` · `views/users/` |
| 2 | Profils : profil personnel (tous rôles) + fiche détaillée d'un utilisateur (admin) | `ProfileController` (`profil`, `profil_password`) · `views/profile/`, `views/users/show.php` |
| 3 | Recherche avancée : texte, rôle, statut, gouvernorat, période d'inscription, jamais connectés, tri par colonne | `UserController::index` · `views/users/index.php` |
| 4 | Pagination (10/20/50 par page), filtres et tri conservés d'une page à l'autre | `views/partials/pagination.php` |
| 5 | Activation / désactivation des comptes (éjection immédiate de la session) | `UserController::toggle` |

Garde-fous : dernier admin actif non supprimable/désactivable/rétrogradable, pas d'auto-suppression ni d'auto-désactivation, suppression et bascule en POST + CSRF uniquement, toutes les actions écrites dans `audit_log`.

### Fonctions par rôle (utilisateurs « métier »)

| Rôle | Fonction | Où |
|---|---|---|
| Agriculteur | CRUD de **ses** exploitations (recherche, filtre gouvernorat, tri, pagination, refus de suppression si parcelles) | `ExploitationController` · `views/exploitations/` |
| Agriculteur | Annuaire des spécialistes (filtres spécialité, zone, disponibilité) | `SpecialistController::directory` · `views/specialists/directory.php` |
| Agriculteur | Tableau de bord : mes exploitations + dernières notifications | `DashboardController::farmer` |
| Spécialiste | Profil professionnel (spécialité, expérience, zone, disponibilité, présentation) | `SpecialistController::profile` · table `specialiste_profils` |
| Spécialiste | Données agricoles en **lecture seule** (liste des agriculteurs, fiche avec exploitations ; aucun e-mail ni téléphone exposé) | `AgriDataController` · `views/agri_data/` |
| Tous les rôles | Centre de notifications (lues / non lues, filtre par type, tout marquer lu, supprimer) ; la cloche mène à la page | `NotificationController` · `views/notifications/` |

Sécurité appliquée à chaque fonction : accès par permission (`exploitations.manage_own`, `specialistes.view`, `specialiste.profile.edit`, `agri_data.view_all`) vérifié côté serveur, requêtes filtrées par propriétaire (anti-IDOR, 404 sur les objets d'autrui), POST + CSRF pour toute écriture, validation PHP complète + contrôle de saisie JavaScript (`form[data-validate]`), échappement `e()` en sortie, actions écrites dans `audit_log`.

**Observations & Conseils : CRUD, contrôle de saisie et règles métiers** (voir `MODULE_OBSERVATIONS.md`).

Autres modules : **en cours** (voir §10 du cahier des charges).

## Honnêteté technique
- Valeurs agronomiques, tarif de l'eau et seuils de stress hydrique : **hypothèses de démonstration** (colonne `statut_valeur`).
- Diagnostic par photo : aucun modèle d'IA fourni ; le mode `demo` sera toujours étiqueté « valeurs fictives ».
