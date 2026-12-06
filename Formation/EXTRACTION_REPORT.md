# Rapport d'extraction : module Formations (AgriSmart AI)

Source : `AgriSmartAI_FINAL_FIXED.zip` (dossier racine `AgriSmartAI_FINAL_FIXED/`, 176 fichiers). Cible : `Formation/` (87 fichiers).

## 1. État de la vérification (lire en premier)
- **Aucun code n'a été exécuté.** PHP et MySQL ne sont pas disponibles dans mon environnement : pas de `php -l`, pas d'import SQL, pas de navigation dans l'application.
- Réalisé : contrôles **statiques** (`tests/static_checks.py`, rejouable chez vous) : équilibre des `{ } ( ) [ ]` PHP (analyse allégée, ≠ `php -l`), 100 % des `require/include` résolus, 29 routes → contrôleur/méthode/permission/rôle valides, tous les `url()/redirect()` et assets résolus, tables et colonnes SQL (INSERT, UPDATE, `alias.colonne`) comparées à `install.sql`, ordre des clés étrangères, absence de chemins absolus. Résultat : 0 erreur. Je l’ai validé en y injectant volontairement des fautes (délimiteur, colonne, route, asset, include, permission, clé étrangère) : toutes détectées.
- Réalisé aussi : comparaison avec le projet d'origine : aucune fonction ni classe du projet principal non livrée n'est appelée par le module ; test de `.gitignore` sur une copie temporaire (86 fichiers suivis avant ajout du rapport, secrets/logs/uploads ignorés).
- **À faire chez vous** : importer `install.sql`, lancer `python3 tests/static_checks.py` avec `php` dans le PATH (ajoute `php -l`), parcourir les écrans admin et agriculteur. Les « fonctionnalités conservées » reposent sur le fait que les contrôleurs de la logique métier, services et la plupart des vues sont copiés **à l'identique** (44 fichiers identiques, voir §3), pas sur un test d'exécution.

## 2. Écarts avec la demande
- `TrainingC.php` n'existe pas : les contrôleurs sont `FormationC.php` (agriculteur) et `FormationAdminC.php` (admin).
- Le ZIP s'appelle `AgriSmartAI_FINAL_FIXED` (pas `AgriSmartAI_FINAL`). Le projet principal n'a pas été modifié (empreintes SHA-256 des 176 fichiers comparées avant/après : identiques ; le ZIP d'origine est inchangé).
- Pas de module « suivi/progression de cours » : il n'existe pas dans le projet (seulement inscriptions, statuts, notifications, statistiques). Rien n'a été inventé.
- Suite de tests fonctionnels `run_tests_formations.sh` et `mock_services.py` **non repris** : liés aux données/comptes du projet principal (compte expert, page profil, textes) ; les adapter sans pouvoir les exécuter aurait produit des tests non fiables.

## 3. Fichiers extraits
Identiques à l'original (44) : `controllers/FormationAdminC.php`, `NotificationC.php` ; `core/FormationNotifier.php`, `FormationRecommender.php`, `FormationStats.php`, `formations_helpers.php`, `MailGateway.php`, `SmsGateway.php` ; `models/Utilisateur.php` ; `views/admin/formations/` (sauf `inscription.php`), `views/formations/` (`mine`, `show`, `success`), `views/emails/formation.php`, `views/notifications/index.php`, `views/partials/` (`icons`, `pagination`, `farm-iso`) ; `public/assets/` (`app.css`, `formations.css`, `landing.css`, `app.js`, `formations.js`, `formations-charts.js`, Chart.js, `logo.svg`, `logo-mail.png`) ; `scripts/retry_notifications.php` ; les `.htaccess`. Copiés aussi : `lib/phpmailer/` et `public/assets/fonts/`.
Modifiés (voir §5) : `index.php`, `config/*`, `controllers/FormationC.php`, `AuthC.php`, `HomeC.php`, `core/BaseController.php`, `core/helpers.php`, `routes/routes.php`, `views/layouts/*`, `views/partials/nav.php`, `auth-side.php`, `views/auth/login.php`, `views/front/home.php`, quatre vues formations, SQL, docs.
Non repris (autres modules) : tous les autres contrôleurs/modèles/vues (Admin, User, Observation, Conseil, Consultation, Exploitation, Specialist, Profile, AgriData, Dashboard), `sante.js`, `schema.sql`/`seed*.sql`/`upgrade_*.sql`/`demo_data.sql` d'origine, `lib` hors PHPMailer, tests des autres modules, `auth-plant.jpg`, `hero-island.jpg`, documentation des autres modules, 22 fonctions utilitaires inutilisées de `helpers.php` (graphiques SVG PHP, libellés consultations/santé, etc.).
Remarque : `app.css` et `landing.css` sont copiés entiers (design system partagé) ; ils contiennent des styles d'autres modules inutilisés ici.

## 4. Dépendances au projet principal et traitement
| Dépendance | Traitement |
|---|---|
| `config::getConnexion()` | `config/config.php` copié ; base par défaut `agrismart_formation` |
| `BaseController` (auth, rôles, permissions, CSRF, audit, notify, render) | version locale identique, sans les pastilles des autres modules |
| Authentification / sessions (`AuthC`) | `AuthC` local : connexion/déconnexion seulement (CSRF, limite d'échecs, profil vérifié) |
| Rôles et permissions | tables `permissions`/`role_permissions`, seules `formations.browse` / `formations.manage` |
| Tables `users`, `exploitations`, `parcelles`, `cultures`, `parcelle_cultures`, `observations`, `notifications`, `audit_log` | copiées avec leurs définitions réelles dans `install.sql` (tables « de support ») |
| Helpers (`url`, `e`, `flash`…) | `core/helpers.php` : 19 fonctions reprises à l'identique, sauf `home_action_for_role` |
| Navigation, layouts, icônes | layouts/nav copiés et adaptés ; liens vers routes absentes protégés par `route_exists()` |
| Routes extérieures (`profil`, `exploitation_create`, `user_show`, `register`, `forgot`, `parcelles`, `admin_settings`) | liens masqués si la route n'existe pas (contrôlé par le script statique) |
| Accueil public (3 formations) | `HomeC` + `front/home.php` allégés |
| Table `consultations` (pastilles de menu) | non reprise (hors module) |

## 5. Modifications apportées
1. `index.php`/`config.php` : nom de base lu dans la config dans le message d'erreur, préfixe de log `[Formation]`.
2. `config/parametres.php` : base `agrismart_formation` ; exemples d'URL `notifications*`.
3. `home_action_for_role()` : admin → `admin_formations`, sinon `formations`.
4. `FormationC` : message e-mail invalide ne cite « Mon profil » que si la route existe.
5. Vues `register`, `index`, `inscription`, `_card` : gardes `route_exists`; la carte publique mène à `login` faute de `register`.
6. `layouts/app.php` : accueil via `home_action_for_role`, menu « parent » limité au module, recherche de la barre admin → inscriptions, entrées de profil protégées.
7. Connexion : profils Agriculteur/Administrateur seulement ; liens « oublié »/« créer un compte » protégés.
8. Nouveau : `tests/static_checks.py`, `.gitignore`, `README.md`, `docs/MODULE_FORMATIONS.md` (adapté), ce rapport.

## 6. Base de données
`install.sql` : 14 tables = 4 du module (`formations`, `formation_cultures`, `inscriptions_formations`, `notifications_formations`, clés primaires/étrangères/index/UNIQUE identiques à l'original) + 10 tables de support. Données : 2 comptes, 2 permissions, 8 cultures. `demo_data.sql` : 27 agriculteurs, données agricoles de karim, 8 formations + 1 brouillon. Base distincte (`agrismart_formation`) : `agrismart_ai` n'est jamais touchée. Le mot de passe de démo est celui de l'original (`AgriSmart@2026`).

## 7. Limites et constats
- Sans gestion des exploitations/parcelles/profil dans ce module, les recommandations et le formulaire d'inscription s'appuient sur `demo_data.sql`.
- Constat hérité de l'original, **non corrigé** : les alertes in-app enregistrent une URL complète dans `lien`, alors que `NotificationC::read()` n'accepte qu'un nom d'action ; le bouton « Ouvrir » ramène donc à la liste des notifications.
- Le compte `specialiste` du projet principal n'est pas repris (aucune permission du module).
- Envois e-mail/SMS : non testés ici, configuration à fournir (voir README).

## 8. Livrables
`Formation/`, `Formation_Git_Ready.zip` (sans dépôt `.git`), `database/install.sql`, `README.md`, `.gitignore`, `EXTRACTION_REPORT.md`. Aucun dépôt distant créé, rien publié.
