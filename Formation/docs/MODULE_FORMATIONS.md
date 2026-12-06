# Module « Gestion des formations agricoles » (version indépendante)

Catalogue, recommandations, inscription, notifications SMS/e-mail, administration et statistiques.
Version extraite d'AgriSmart AI : le noyau dont dépendait le module (session, authentification, rôles/permissions, `config::getConnexion()`, `BaseController`, routeur, layouts) est fourni sous forme **locale** (voir `EXTRACTION_REPORT.md`). Installation : voir `README.md`.

## 2. Activer les e-mails (PHPMailer + SMTP)
Les identifiants ne sont **jamais** dans le code versionné. Copier `config/notifications.local.php.example` en `config/notifications.local.php` (ignoré par git, dossier `config/` interdit d'accès web) :

```php
return [
  'app_url' => 'http://localhost/Formation',
  'mail' => ['enabled' => true, 'host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls',
             'username' => 'compte@gmail.com', 'password' => 'MOT_DE_PASSE_D_APPLICATION',
             'from_email' => 'compte@gmail.com', 'from_name' => 'AgriSmart AI'],
];
```
Gmail : activer la validation en 2 étapes puis créer un **mot de passe d'application**. Alternative : variables d'environnement `AGRI_MAIL_ENABLED`, `AGRI_MAIL_HOST`, `AGRI_MAIL_PORT`, `AGRI_MAIL_SECURE` (`tls`, `ssl` ou `none`), `AGRI_MAIL_USER`, `AGRI_MAIL_PASS`, `AGRI_MAIL_FROM`. `app_url` sert aux liens des e-mails.

## 3. Activer les SMS (API REST générique)
Aucun fournisseur n'est imposé : `core/SmsGateway.php` appelle l'API REST de **votre** fournisseur (opérateur ou agrégateur SMS en Tunisie) selon `config/notifications.php` → `sms` :

| Réglage | Rôle |
|---|---|
| `url` | point d'accès REST du fournisseur |
| `auth` | `bearer`, `header` (+`name`), `basic` (`user:pass`), `query` ou `none` |
| `format` | `json` ou `form` |
| `body` | corps de la requête avec marqueurs `{to}` (+216…), `{to_local}`, `{message}`, `{sender}` |
| `success_path` / `success_value` | condition de succès dans la réponse JSON (en plus du HTTP 2xx) |
| `id_path` / `error_path` | où lire l'identifiant du message et le message d'erreur |

Exemple (`config/notifications.local.php`) :
```php
'sms' => ['enabled' => true, 'url' => 'https://api.exemple-sms.tn/v1/send',
          'auth' => ['type' => 'header', 'name' => 'X-Api-Key', 'value' => 'VOTRE_CLE'],
          'body' => ['recipient' => '{to}', 'text' => '{message}', 'from' => '{sender}'], 'id_path' => 'data.messageId'],
```
Les numéros sont normalisés en `+216XXXXXXXX` (mobiles tunisiens 2x/4x/5x/9x). **Non testé avec un vrai fournisseur** (information reprise du projet d'origine, où l'adaptateur avait été testé contre une API locale de test). Ce livrable n'a pas non plus exécuté d'envoi.

**Sans configuration**, rien n'est envoyé ni simulé : chaque notification est enregistrée « échouée » avec le motif « canal non configuré » ; l'admin le voit (bandeau + insight) et peut relancer après configuration.

## 4. Relances
- *Admin → Notifications SMS/e-mail* : **Réessayer** (une ligne) ou **Relancer tous les échecs** (5 tentatives max par notification, configurable : `max_attempts`).
- Automatique : planifier `php scripts/retry_notifications.php` (cron / Planificateur de tâches Windows, `C:\xampp\php\php.exe`).
- Journal technique : `storage/logs/formations.log` (jamais de secret).

## 5. Règles métier
- **Places occupées** = demandes *en attente* + *confirmées* (une demande réserve sa place ; un refus ou une annulation la libère). L'inscription verrouille la formation (`SELECT … FOR UPDATE`) : impossible de dépasser la capacité, même à deux simultanément.
- **Doublons** : `UNIQUE (formation_id, user_id)`. Après **annulation**, la même ligne est réactivée (cycle +1, nouvelle demande, nouvelles notifications). Après un **refus**, la réinscription est bloquée.
- **États** d'une formation : Ouverte, Bientôt disponible (date d'ouverture future), Complète, Inscriptions closes, En cours, Terminée, Brouillon, Archivée.
- **Annulation par l'agriculteur** jusqu'à *N jours avant le début* (N défini par l'admin, par formation) ; l'admin peut annuler une inscription confirmée.
- **Suppression** : sans inscription → suppression définitive ; avec inscriptions actives → refusée (dépublier ou traiter d'abord) ; historique seulement ou formation terminée → **archivage** (historique et statistiques conservés).
- **Modification** : capacité jamais inférieure aux places occupées ; changement de date/lieu → les inscrits reçoivent une notification dans l'application.
- **Suppression d'un compte utilisateur** : ses inscriptions et notifications sont supprimées avec lui (cohérent avec le reste de la plateforme).

## 6. Recommandations (sans IA)
Règles explicites appliquées aux données réelles de l'agriculteur : cultures en cours (`parcelle_cultures`) ↔ cultures ciblées par la formation, familles de cultures, méthode d'irrigation et source d'eau, type de sol, observations de santé des 90 derniers jours, gouvernorat. Chaque recommandation affiche sa justification. Aucune IA n'est revendiquée.

## 7. Statistiques
Tout est calculé par MySQL. Inscriptions filtrées sur leur date de dépôt, formations sur leur date de début ; participants = agriculteurs distincts confirmés ; remplissage = places occupées / capacité. Période : aujourd'hui, semaine, mois, année, depuis le début, personnalisée. Les « insights » sont générés à partir de ces chiffres (formation populaire, meilleur remplissage, domaines, gouvernorats, formations à promouvoir, pic de demande, demandes en retard, notifications en échec).

## 8. Sécurité
PDO préparé partout ; échappement systématique (XSS) ; CSRF sur tous les POST ; rôles contrôlés côté serveur par le routeur ; uploads : taille, MIME réel, dimensions, ré-encodage GD, nom aléatoire, dossier sans exécution ; export CSV protégé contre l'injection de formules ; anti-IDOR ; actions importantes tracées par `audit()`.

## 9. Fichiers du module
`controllers/FormationC.php`, `FormationAdminC.php`, `NotificationC.php` (alertes dans l'application), `AuthC.php`, `HomeC.php` · `core/FormationNotifier.php`, `MailGateway.php`, `SmsGateway.php`, `FormationRecommender.php`, `FormationStats.php`, `formations_helpers.php`, `helpers.php`, `BaseController.php` · `views/formations/*`, `views/admin/formations/*`, `views/emails/formation.php`, `views/notifications/`, `views/front/home.php`, `views/layouts/`, `views/partials/` · `public/assets/` · `config/` · `database/install.sql`, `demo_data.sql` · `lib/phpmailer/` · `scripts/retry_notifications.php` · `tests/static_checks.py`.

## 10. Réintégration dans AgriSmart AI
Les noms de routes, de tables, de permissions et de classes sont identiques à ceux du projet principal. Copier `controllers/Formation*.php`, `core/Formation*.php`, `core/formations_helpers.php`, `core/MailGateway.php`, `core/SmsGateway.php`, les vues et assets du module, `config/notifications.php` et `lib/phpmailer/` ; recopier le bloc « Formations » de `routes/routes.php` et les entrées de `views/partials/nav.php` ; importer uniquement les 4 tables du module et les 2 permissions (section A et permissions de `database/install.sql`). Ne **pas** copier `AuthC`, `HomeC`, `BaseController`, `helpers.php`, `home_action_for_role()` ni les tables de support : le projet principal a les siens.
