# Module Formations agricoles : AgriSmart AI (version indépendante)

## Présentation
Module « Gestion des formations agricoles » extrait du projet AgriSmart AI pour être développé et versionné séparément (Git). Il fonctionne seul : il embarque sa propre authentification, son routeur, ses layouts et sa propre base MySQL `agrismart_formation`.

## Fonctionnalités
**Espace agriculteur** : catalogue (recherche, filtres domaine/niveau/disponibilité/dates, tri, pagination), recommandations expliquées (règles agronomiques, sans IA), détail d'une formation, inscription (CSRF, contrôle des places, anti-doublon, exploitation/parcelle), « Mes formations », annulation, alertes dans l'application.
**Espace administrateur** : dashboard et statistiques (Chart.js, filtres de période), CRUD des formations (brouillon/publication, ouverture des inscriptions, image de couverture, archivage), traitement des inscriptions (confirmer/refuser/annuler), exports CSV, historique des notifications SMS/e-mail avec relance.
**Notifications** : e-mail (PHPMailer/SMTP) et SMS (API REST générique), historique et relances (voir `docs/MODULE_FORMATIONS.md`).

## Architecture
```text
Formation/
├── index.php            point d'entrée + routeur
├── routes/routes.php    table des routes (action => contrôleur, méthode, accès)
├── controllers/         FormationC, FormationAdminC, NotificationC, AuthC (connexion), HomeC
├── core/                BaseController, helpers, services (Notifier, Recommender, Stats, Mail/SmsGateway)
├── models/              Utilisateur
├── views/               formations/, admin/formations/, emails/, notifications/, front/, auth/, layouts/, partials/
├── public/assets/       css/, js/ (dont Chart.js), fonts/, img/
├── config/              parametres.php (MySQL), notifications.php, notifications.local.php.example
├── database/            install.sql, demo_data.sql
├── lib/phpmailer/       PHPMailer (fourni localement)
├── scripts/             retry_notifications.php (relance en ligne de commande)
├── tests/               static_checks.py
├── docs/                MODULE_FORMATIONS.md
├── uploads/formations/  images de couverture (non versionnées)
└── storage/logs/        journaux (non versionnés)
```

## Technologies
PHP 8.1+ (MVC maison, PDO), MySQL/MariaDB, HTML/CSS/JavaScript, Chart.js (local), PHPMailer 6.9.3 (local).

## Prérequis
XAMPP (Apache + MySQL) avec PHP 8.1 ou plus. Extensions : `pdo_mysql`, `curl`, `fileinfo`, `mbstring` ; `gd` (redimensionnement des images) et `openssl` (SMTP chiffré) recommandées. Toutes sont actives par défaut dans XAMPP.

## Installation sous XAMPP
1. Copier le dossier `Formation` dans `C:\xampp\htdocs\` (le dossier doit s'appeler `Formation`, ou adaptez l'URL).
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.

## Installation de la base de données (phpMyAdmin)
1. Ouvrir `http://localhost/phpmyadmin` → onglet **Importer** → choisir `database/install.sql` → **Exécuter**. La base `agrismart_formation` est créée (14 tables, 2 comptes, permissions, 8 cultures).
2. Facultatif : importer ensuite `database/demo_data.sql` (comptes agriculteurs, exploitations/parcelles de karim, 8 formations publiées + 1 brouillon).

⚠️ `install.sql` réinitialise les tables du module dans `agrismart_formation` uniquement ; il ne touche jamais à la base `agrismart_ai` du projet principal.

## Configuration de la connexion MySQL
Valeurs par défaut (`config/parametres.php`) : hôte `localhost`, base `agrismart_formation`, utilisateur `root`, mot de passe vide (XAMPP). Pour changer, modifier ce fichier ou définir les variables d'environnement `AGRI_DB_HOST`, `AGRI_DB_NAME`, `AGRI_DB_USER`, `AGRI_DB_PASS`. Le mode debug (`AGRI_DEBUG`, actif par défaut) est à mettre à `0` hors développement.
E-mail/SMS : copier `config/notifications.local.php.example` en `config/notifications.local.php` (ignoré par Git) ; sans configuration, les notifications sont enregistrées « échouées » avec leur motif et peuvent être relancées.

## Lancement
Ouvrir `http://localhost/Formation/`. Alternative avec PHP en ligne de commande, depuis le dossier du module : `php -S localhost:8000` puis `http://localhost:8000/`.

## Comptes de démonstration (mot de passe : `AgriSmart@2026`)
À la connexion, choisir le profil correspondant au compte.
| Compte | Profil | Source |
|---|---|---|
| `admin@agrismart.local` | Administrateur | install.sql |
| `karim@agrismart.local` | Agriculteur (olivier, blé, tomate ; **sans téléphone** : il sera demandé à la 1re inscription) | install.sql + demo_data.sql |
| `demo01@agrismart.local` … `demo29@agrismart.local` (sauf demo10, demo20) | Agriculteurs avec téléphone | demo_data.sql |
`demo07`, `demo14`, `demo21`, `demo28` sont **suspendus** (connexion refusée, pour tester ce cas). Aucune inscription ni statistique fictive n'est créée : les graphiques se remplissent à l'usage.

## Limites de la version indépendante
Ne sont **pas** dans ce module (ils restent dans AgriSmart AI) : inscription publique, mot de passe oublié, profil utilisateur, gestion des exploitations/parcelles/cultures, comptes experts. Les liens correspondants sont masqués ; les données de profil agricole proviennent de `demo_data.sql` ou de la base.

## Vérifications
`python3 tests/static_checks.py` : contrôles statiques (délimiteurs PHP, includes, routes, assets, tables/colonnes SQL). Si `php` est dans le PATH, il lance aussi `php -l`. Ce n'est pas un test d'exécution.

## Git
Rien n'a été publié. Depuis le dossier `Formation` :
```bash
git init
git add .
git commit -m "Initial commit - Module Formation"
# puis, quand vous le déciderez :
git branch -M main
git remote add origin <URL_DE_VOTRE_DEPOT>
git push -u origin main
```
Le `.gitignore` exclut journaux, images téléversées et `config/notifications.local.php` (secrets).

## Dépendances
Aucune dépendance Composer/npm. Aucune dépendance à `AgriSmartAI_FINAL` à l'exécution. Pour réintégrer le module dans le projet principal : voir `docs/MODULE_FORMATIONS.md` §10 et `EXTRACTION_REPORT.md`.
