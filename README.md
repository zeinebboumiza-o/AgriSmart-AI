# AgriSmart AI (AgriSmartAI_FINAL)

Plateforme de gestion agricole intelligente : projet Technologies Web 2A, équipe KEY UNIT.
Cahier des charges complet : `docs/CAHIER_DES_CHARGES.md`.

## Installation (XAMPP)
1. Copier le dossier `AgriSmartAI_FINAL` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. phpMyAdmin > onglet **SQL** : exécuter `database/schema.sql`, puis `database/seed.sql`.
   (Optionnel, pour tester la pagination : `database/seed_demo_users.sql` ajoute 30 comptes de démo.)
   (Optionnel : `database/seed_demo_roles.sql` ajoute 2 exploitations à « karim » et le profil du spécialiste.)
   **Base déjà installée avant cette mise à jour ?** Exécuter seulement `database/upgrade_roles.sql` (idempotent).
   **Base installée avant la refonte UI ?** Exécuter aussi `database/upgrade_redesign.sql` (idempotent, ajoute la table `consultations`).
   **Module « Suivi de la santé des cultures »** : base déjà installée → exécuter `database/upgrade_sante.sql` (remplace l'ancienne table `conseils`) ;
   puis, pour la démo, `database/seed_demo_sante.sql` (parcelles, cultures, observations et conseils de « karim »).
4. Ouvrir http://localhost/AgriSmartAI_FINAL/index.php
   (si MySQL a un mot de passe : le renseigner dans `config/parametres.php`).

## Refonte UI (décembre 2026)
Nouvelle direction artistique commune, connexion **par profil** (Agriculteur / Expert / Administrateur, rôle vérifié en base),
inscription expert soumise à validation, espaces Admin et Expert à barre latérale, espace Agriculteur horizontal,
module **Demandes & consultations**. Détail complet, fichier par fichier : `docs/REFONTE_UI.md`.

## Module « Suivi de la santé des cultures » (Observation 1—N Conseil)
CRUD des observations (agriculteur, Front Office) et des conseils (expert), supervision et modération (admin, Back Office),
validation JS + PHP, règles métier R1 à R15, et métier avancé **suivi de l'efficacité des conseils** (retour de l'agriculteur,
réouverture automatique, taux d'efficacité, badge « conseil éprouvé »). Détail complet : `docs/MODULE_SANTE.md`.

## Comptes de démonstration (mot de passe : `AgriSmart@2026`)
Sur la page de connexion, choisir le profil correspondant au compte.
| Rôle | E-mail |
|---|---|
| Administrateur | admin@agrismart.local |
| Expert (spécialiste) | specialiste@agrismart.local |
| Agriculteur | karim@agrismart.local |
À changer avant toute mise en ligne.

## Tests
- `bash tests/run_tests.sh` : 34 contrôles (authentification, rôles, CSRF, injection SQL, XSS, sessions, reset de mot de passe, anti brute-force).
- `bash tests/run_tests_m1.sh` : 68 contrôles de la gestion des utilisateurs (CRUD, profil, recherche, pagination, activation, garde-fous).
- `bash tests/run_tests_roles.sh` : 72 contrôles des fonctions agriculteur et spécialiste (accès par rôle, CRUD exploitations, anti-IDOR, notifications, annuaire, profil pro, données agricoles).
- `bash tests/run_tests_sante.sh` : module santé des cultures (CRUD Observation et Conseil, validation, règles R1-R15, retour et efficacité, Back Office).
- `bash tests/run_tests_redesign.sh` : 92 contrôles de la refonte (profil à la connexion, inscription expert, cloisonnement des espaces, consultations, back office).
Prérequis PHP : 8.1+ avec `pdo_mysql`.

## Avancement
Socle MVC + sécurité + authentification + 3 espaces + site public : **terminés et testés**.
**Membre 1, Gestion des utilisateurs : terminé et testé** (5 tâches) :

| # | Tâche | Où |
|---|---|---|
| 1 | CRUD utilisateurs (admin) : créer, consulter, modifier, supprimer | `UserC` : `user_create`, `user_show`, `user_edit`, `user_delete` · `views/users/` |
| 2 | Profils : profil personnel (tous rôles) + fiche détaillée d'un utilisateur (admin) | `ProfileC` (`profil`, `profil_password`) · `views/profile/`, `views/users/show.php` |
| 3 | Recherche avancée : texte, rôle, statut, gouvernorat, période d'inscription, jamais connectés, tri par colonne | `UserC::index` · `views/users/index.php` |
| 4 | Pagination (10/20/50 par page), filtres et tri conservés d'une page à l'autre | `views/partials/pagination.php` |
| 5 | Activation / désactivation des comptes (éjection immédiate de la session) | `UserC::toggle` |

Garde-fous : dernier admin actif non supprimable/désactivable/rétrogradable, pas d'auto-suppression ni d'auto-désactivation, suppression et bascule en POST + CSRF uniquement, toutes les actions écrites dans `audit_log`.

### Fonctions par rôle (utilisateurs « métier »)

| Rôle | Fonction | Où |
|---|---|---|
| Agriculteur | CRUD de **ses** exploitations (recherche, filtre gouvernorat, tri, pagination, refus de suppression si parcelles) | `ExploitationC` · `views/exploitations/` |
| Agriculteur | Annuaire des spécialistes (filtres spécialité, zone, disponibilité) | `SpecialistC::directory` · `views/specialists/directory.php` |
| Agriculteur | Tableau de bord : mes exploitations + dernières notifications | `DashboardC::farmer` |
| Spécialiste | Profil professionnel (spécialité, expérience, zone, disponibilité, présentation) | `SpecialistC::profile` · table `specialiste_profils` |
| Spécialiste | Données agricoles en **lecture seule** (liste des agriculteurs, fiche avec exploitations ; aucun e-mail ni téléphone exposé) | `AgriDataC` · `views/agri_data/` |
| Tous les rôles | Centre de notifications (lues / non lues, filtre par type, tout marquer lu, supprimer) ; la cloche mène à la page | `NotificationC` · `views/notifications/` |

Sécurité appliquée à chaque fonction : accès par permission (`exploitations.manage_own`, `specialistes.view`, `specialiste.profile.edit`, `agri_data.view_all`) vérifié côté serveur, requêtes filtrées par propriétaire (anti-IDOR, 404 sur les objets d'autrui), POST + CSRF pour toute écriture, validation PHP complète + contrôle de saisie JavaScript (`form[data-validate]`), échappement `e()` en sortie, actions écrites dans `audit_log`.

Modules M2 à M5 : **en cours** (voir §10 du cahier des charges).

## Honnêteté technique
- Valeurs agronomiques, tarif de l'eau et seuils de stress hydrique : **hypothèses de démonstration** (colonne `statut_valeur`).
- Diagnostic par photo : aucun modèle d'IA fourni ; le mode `demo` sera toujours étiqueté « valeurs fictives ».
