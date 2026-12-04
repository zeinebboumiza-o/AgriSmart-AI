# AgriSmart AI : Cahier des charges technique (v1.0)

Groupe **KEY UNIT** · Module « Projet Technologies Web 2A » · UP WEB 2026-2027

Hiérarchie des sources (règle absolue du brief) :
**Présentation = besoins métiers · Workshop = exigences de sécurité/architecture · Mail de l'enseignante = exigences de validation.**
Légende : **[P]** exigence issue de la présentation · **[W]** du workshop · **[D]** décision de l'équipe (messages du chef de projet) · **[X]** extension proposée par le développeur, *non officielle*.

---

## 0. Informations manquantes ou à confirmer (à lire en premier)

| # | Constat | Traitement retenu |
|---|---------|-------------------|
| 1 | **Le mail de Mme IBN ELFEKIH n'a pas été fourni.** Le document 1 reçu est le brief de reconstruction, tronqué après la section M5 (« Pagination »). Les exigences de validation (barème, livrables, date, nombre de CRUD, jointures, contrôles de saisie, etc.) sont donc **inconnues**. | Aucune exigence de validation n'est inventée. Dès réception du mail, la section 9 sera complétée et la conformité vérifiée. |
| 2 | Le brief annonce des parties au-delà de M5 (tests, livrables, etc.) qui ont été coupées. | À renvoyer. |
| 3 | La présentation ne définit **aucune formule, aucun seuil, aucun barème** (besoin en eau, stress hydrique, prix de l'eau). Seul exemple chiffré : diapo 12 (1 200 m³ → 360 DT ; –20 % → 960 m³ → 288 DT ; risque « Faible » → « À surveiller »). | Formules documentées en §6 ; tous les paramètres sont des **hypothèses de démonstration** marquées `hypothese_demo` en base et modifiables dans les paramètres. Le tarif 0,300 DT/m³ est **déduit** de la diapo 12. |
| 4 | Aucun modèle d'IA, aucune clé API météo n'est fourni. | Moteur de diagnostic en mode `demo` explicitement étiqueté ; interface prête pour un vrai moteur (§5-M3). Météo : voir §5-M2. |
| 5 | Les chiffres du Back Office (diapo 25 : 1 248 agriculteurs, 8 530 analyses, 94 % de précision) et du Front Office (diapo 24) sont des **maquettes**. | L'application n'affiche **que des valeurs calculées depuis MySQL**. La « précision IA » n'est affichée que si elle est mesurable (taux d'accord des validations de spécialistes), sinon « n/d ». |
| 6 | Écarts brief ↔ présentation : (a) le brief place les exploitations dans M2, la présentation dans **M1** ; (b) le brief demande vert sauge/beige, la charte (diapos 22-23) impose **Vert #2E7D32 · Or #F9A825 · Bleu #1B3A57 · Blanc**, Helvetica Bold. | La présentation prévaut : exploitations en M1 ; charte officielle respectée. Beige/sauge servent uniquement de **teintes neutres de fond** (le fond des diapos est déjà crème). |
| 7 | Le workshop impose 2 rôles (`user`, `admin`) ; le chef de projet [D] en veut 3. | `users.role` étendu : `agriculteur`, `specialiste`, `admin`. Les règles du workshop (rôle jamais choisi par le visiteur, forcé à l'inscription, re-vérifié à chaque requête) restent appliquées. |
| 8 | « Français et arabe disponibles » (diapo 24). | Colonne `users.langue` prévue. Interface FR d'abord ; arabe + RTL **planifiés en phase finale**, non garantis tant que non livrés. |
| 9 | Pas de serveur mail sous XAMPP. | Réinitialisation de mot de passe par jeton ; en dev, le lien est écrit dans `storage/logs/mail.log` (SMTP configurable ensuite). |

---

## 1. Objectifs et périmètre

Problématique **[P]** : *aider les petits et moyens agriculteurs tunisiens à gérer efficacement leurs exploitations et préserver les ressources naturelles grâce à une plateforme centralisée intégrant l'IA.* Trois verbes : **Centraliser · Économiser · Décider**. Thématique : transition écologique, agriculture, gestion durable des ressources. Slogan : *Écouter la terre. Décider mieux. Préserver demain.*
Parcours en 7 étapes **[P]** : Enregistrer → Suivre → Irriguer → Photographier → Recevoir → Simuler → Comprendre.
Valeur ajoutée **[P]** : combinaison *Gestion de l'exploitation + Irrigation et ressources + Diagnostic par photo + Simulateur « Et si… ? »*. Contribution aux ODD 2, 6, 12, 13, 15 (« une contribution, pas une garantie »).

## 2. Acteurs et rôles **[P][D]**

| Acteur | Rôle applicatif | Espace | Périmètre |
|---|---|---|---|
| Agriculteur | `agriculteur` | Front Office (sidebar verte) | Ses propres exploitations, parcelles, cultures, irrigations, diagnostics, scénarios, récoltes, dépenses, rapports. Jamais les données d'autrui. |
| Spécialiste agricole | `specialiste` | Espace spécialiste (shell distinct) | Lecture des données agricoles autorisées et des diagnostics ; valider/corriger un diagnostic ; ajouter conseils et recommandations. **Aucun droit d'administration.** |
| Administrateur | `admin` | Back Office (sidebar bleue) | Utilisateurs, rôles, permissions, paramètres, base maladies/traitements, catalogue cultures, tableau de bord global. |
| API Météo | système externe | n/a | Prévisions et alertes (M2). |

Permissions : table `permissions` + `role_permissions` (20 permissions seedées), **modifiables par l'admin** ; contrôle toujours **côté serveur** via `requireRole()` / `requirePermission()`.
Note : le workshop réserve le Back Office à l'admin. L'« espace spécialiste » est un troisième espace distinct (même moteur de layout, thème et menu propres) afin de ne pas violer cette règle **[D]**.

## 3. Exigences de sécurité **[W]** (critères obligatoires)

| Risque | Mesure | Où |
|---|---|---|
| Mots de passe | `password_hash(PASSWORD_DEFAULT)` / `password_verify()`, partout (inscription, création admin, reset) | AuthC, UserC |
| Injection SQL | PDO, requêtes préparées, `ATTR_EMULATE_PREPARES=false`, `ERRMODE_EXCEPTION`, connexion Singleton `config::getConnexion()` | config/config.php, controllers |
| XSS | `htmlspecialchars(ENT_QUOTES,'UTF-8')` en sortie (helper `e()`), validation en entrée, CSP | vues, index.php |
| CSRF | jeton par session (`random_bytes(32)`), `hash_equals()`, sur **tous** les POST (pas seulement login/register) | BaseController |
| Fixation de session | `session_regenerate_id(true)` à la connexion | AuthC::login |
| Vol de session | `use_strict_mode`, `cookie_httponly`, `cookie_samesite=Lax` (+ `cookie_secure` si HTTPS) **avant** `session_start()` | index.php |
| Inactivité | expiration 1 800 s | index.php |
| Clickjacking / sniffing | `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Content-Security-Policy` | index.php |
| Élévation de privilèges | rôle forcé à `agriculteur` à l'inscription ; **rôle et statut relus en base à chaque requête protégée** (réponse à la question de réflexion du workshop) ; 403 si rôle insuffisant | BaseController::requireAuth |
| Message d'erreur | générique : « Email ou mot de passe incorrect » | login |
| Uploads (M3) | extension + type MIME réel (`finfo`) + taille max + renommage aléatoire + dossier sans exécution PHP (`.htaccess`) | DiagnosticController |
| Accès aux objets (IDOR) | chaque requête filtre par propriétaire (`user_id`) ou permission | tous les modules |

Écart assumé **[X]** : le CSP du workshop est `default-src 'self'; style-src 'self' 'unsafe-inline'`. Il est conservé tel quel (+ `img-src 'self' data:`) : **aucun script inline, aucun CDN** ; les graphiques sont réalisés en SVG/JS local.

## 4. Architecture MVC **[W]**

Point d'entrée unique `index.php?action=…` (workshop 3.3), routage par table `routes/routes.php`.
- **Models** : entités pures, attributs privés + getters/setters + `fromArray()`. Aucun SQL.
- **Controllers** : toute la logique (SQL préparé, validation, sessions, CSRF, rôles). `BaseController` factorise connexion, auth, permissions, CSRF, flash, rendu.
- **Views** : HTML + `e()` uniquement. Aucune requête SQL.

```
AgriSmartAI_FINAL/
├── index.php                 point d'entrée unique (session → expiration → headers → routage)
├── config/   config.php  database.php
├── core/     BaseController.php  helpers.php
├── routes/   routes.php      (action → contrôleur, méthode, accès)
├── models/   Utilisateur.php  (+ un modèle par entité)
├── controllers/  AuthC, DashboardC, HomeC, (+ un par module)
├── views/    layouts/ auth/ front/ admin/ partials/ + dossiers par module
├── public/assets/ css/ js/ img/   (logo.svg, charte)
├── uploads/diagnostics/      (protégé, hors exécution)
├── database/ schema.sql  seed.sql
├── storage/logs/
└── docs/     CAHIER_DES_CHARGES.md  README.md
```
Écart avec le brief (« Core, Routes, Public, Assets ») : conservés en `core/`, `routes/`, `public/assets/`, **sans** casser la structure imposée par le workshop (config / controllers / models / views / index.php à la racine).

## 5. Modules et fonctionnalités

Colonne vertébrale **[P]** : `Utilisateur 1—N Exploitation 1—N Parcelle`. Toute relation N—N passe par une table de jointure.

### M1 · Utilisateurs & exploitations : *Shahine Ettaieb* · entités Utilisateur, Exploitation
Cas d'utilisation **[P]** : S'inscrire · S'authentifier · Réinitialiser le mot de passe · Gérer son profil et ses exploitations · Gérer les utilisateurs et les rôles · Suspendre un compte.
Fonctionnalités : inscription publique (rôle agriculteur) ; connexion/déconnexion ; reset par jeton (1 h, usage unique, stocké haché) ; profil (édition, changement de mot de passe) ; CRUD exploitations (propriétaire) ; **admin** : CRUD utilisateurs, recherche, tri, filtres (rôle, statut), pagination, changement de rôle, matrice des permissions, suspension/réactivation, historique des actions **[X]**, protection contre l'auto-suppression/auto-rétrogradation du dernier admin.

### M2 · Parcelles, cultures & irrigation : *Hamza Dridi* · entités Parcelle, Culture, ParcelleCulture, Irrigation
Cas d'utilisation **[P]** : Gérer ses parcelles · Associer une culture à une parcelle · Consulter le calendrier d'irrigation (IA) «include» Récupérer les prévisions météo · Enregistrer une irrigation · Recevoir des alertes météo.
Fonctionnalités : CRUD parcelles (sol, source d'eau, méthode, surface, GPS, statut) avec contrôle de cohérence des surfaces ; association parcelle↔culture (surface, semis, stade, statut) ; CRUD irrigations (réalisées/planifiées, volume, coût) ; catalogue de cultures (admin) ; **calendrier d'irrigation recommandé** = besoin hebdomadaire de la culture (§6) − irrigations déjà réalisées − pluie prévue ; **stress hydrique** à 3 niveaux (Faible / À surveiller / Élevé), seuils configurables par culture et par stade **[D]** ; alertes météo.
Météo **[X, à confirmer]** : appel serveur à une API publique sans clé (ex. Open-Meteo) avec cache en base et **mode dégradé manuel** si hors-ligne ; clé et fournisseur dans `config/`. Rien n'est affiché comme prévision si l'appel échoue.
Recherche, tri, filtres multicritères, pagination, vue détaillée et statistiques sur chaque liste.

### M3 · Diagnostic des maladies par photo : *Zeineb Boumiza* · entités Diagnostic, DiagnosticMaladie, Maladie, Traitement
Cas d'utilisation **[P]** : Envoyer une photo de feuille «include» Analyser l'image par IA · Consulter les maladies possibles et la confiance · Demander l'avis d'un spécialiste «extend» · Valider ou corriger le diagnostic (spécialiste) · Gérer la base des maladies et traitements (admin).
Principe **[P]** : *« une aide à la décision, jamais un diagnostic infaillible »*, première mesure suggérée, « ne pas traiter sans avis », bouton « Demander la validation d'un spécialiste ».
Pipeline de la diapo 11 : prétraitement → classification → probabilités par cause → calcul de la confiance.
**Honnêteté technique** : aucun modèle n'est fourni. Le moteur est une interface `DiagnosticEngine` à deux implémentations : `DemoEngine` (résultats **fictifs, bandeau « DÉMONSTRATION – valeurs fictives » imposé**, `mode_analyse='demo'`) et `ExternalEngine` (appel HTTP vers un modèle/API configuré dans `config/ai.php` ; clé hors dépôt). Sans modèle, l'application **ne prétend jamais** produire un diagnostic réel. Prétraitement réellement exécuté côté serveur (validation, redimensionnement GD).
Fonctionnalités : upload sécurisé, association parcelle/culture, historique, recherche/filtres (statut, mode, culture, période), détail avec barres de probabilité, workflow de statuts `analyse → avis_demande → valide/corrige`, conseils du spécialiste, notification à l'agriculteur, CRUD maladies/traitements (admin).

### M4 · Simulateur « Et si… ? » : *Ahmed Mokhtar Mhedhbi* · entités Scénario, Résultat (lié à Parcelle)
Cas d'utilisation **[P]** : Créer un scénario «include» Choisir une parcelle, Définir les hypothèses (eau, culture, engrais) · Comparer les scénarios «include» Calculer l'impact eau et dépenses · Consulter l'historique.
Scénarios **[P]** (diapo 12) : irrigation –X % · changer de culture · engrais plus chers · autre calendrier d'irrigation. Comparaison **Scénario A (situation actuelle)** vs B (et C). Sorties : eau estimée/saison (m³), dépenses d'eau (DT), dépenses d'engrais (DT), **risque de stress hydrique**. Avertissement obligatoire : *« Des estimations qui dépendent des hypothèses et des données saisies : pas des prédictions. »* Historique avec recherche/filtres/suppression ; graphiques comparatifs ; traçabilité des seuils utilisés dans chaque résultat.

### M5 · Récoltes, dépenses & tableau de bord : *Nessrine Najjar* · entités Récolte, Dépense (→ ParcelleCulture), Rapport (→ Exploitation)
Cas d'utilisation **[P]** : Enregistrer une récolte · Enregistrer une dépense · Générer un rapport de rentabilité «include» Suivre les indicateurs d'impact durable (ODD) · «extend» Consulter le tableau de bord (agriculteur **et** administrateur).
Fonctionnalités : CRUD récoltes et dépenses avec filtres (période, exploitation, parcelle, culture, catégorie), tri, pagination, totaux ; rapport de rentabilité figé en base (recettes, dépenses, bénéfice, rendement kg/ha, productivité de l'eau kg/m³, eau totale) avec export imprimable/CSV ; indicateurs ODD **calculés** (ODD 2 rendement, ODD 6 eau/productivité, ODD 12 coûts/ressources, ODD 13 alertes météo gérées, ODD 15 traitements évités signalés) ; **tableau de bord agriculteur** (météo, humidité/irrigations, état des cultures, alertes) et **administrateur** (agriculteurs inscrits, analyses réalisées, précision mesurable, alertes actives, analyses par région/mois).
Limite : « humidité du sol (7 jours) » (diapo 24) suppose des capteurs, que la présentation exclut du périmètre (perspective IoT). Elle sera calculée à partir d'un **bilan hydrique estimé** (apports – besoins), clairement libellé « estimation », et non comme une mesure.

## 6. Formules documentées (hypothèses de démonstration)

Notations : `S` surface (ha), `B_ha` besoin en eau de la culture (m³/ha/saison, table `cultures`), `P_eau` prix de l'eau (DT/m³, `parametres`).
1. Besoin saisonnier : **`B = S × B_ha`**
2. Eau apportée (scénario d'irrigation) : **`A = A_ref × (1 + Δ%/100)`**, avec `A_ref` = volume actuel (irrigations enregistrées, à défaut `B`). Calendrier alternatif : **`A = n × v`** (nombre d'irrigations × volume par irrigation).
3. Coût de l'eau : **`C_eau = A × P_eau`**. Contrôle diapo 12 : 1 200 × 0,3 = 360 DT ; 960 × 0,3 = 288 DT ✔.
4. Coût d'engrais : **`C_eng = S × E_ha × (1 + Δ_prix%/100)`**
5. Ratio : **`r = A / B`** ; risque : `r ≥ seuil_faible → Faible` ; `r ≥ seuil_surveiller → À surveiller` ; sinon **Élevé**.
6. Seuils : recherche dans `stress_seuils` par priorité *(culture, stade)* → *(culture, tout stade)* → *défaut global*. **Valeurs provisoires** : défaut 0,90 / 0,70 ; olivier 0,85 / 0,65 ; tomate 0,90 / 0,75 (0,95 / 0,80 en floraison) ; blé 0,90 / 0,70. Cohérence avec la diapo 12 : `r = 1,0` → Faible ; `r = 0,8` → À surveiller ✔.
7. Rentabilité : `Bénéfice = Σ(quantité × prix de vente) − Σ dépenses` ; `Rendement = Σ kg / S` ; `Productivité de l'eau = Σ kg / Σ m³`.
**Ces valeurs ne sont pas des seuils scientifiques validés.** Elles sont affichées avec la mention « hypothèse de démonstration » et modifiables par l'admin (paramètres + seuils).

## 7. Modèle de données

24 tables (voir `database/schema.sql`) :
`users, permissions, role_permissions, exploitations, password_resets, audit_log, notifications, parametres` (M1) · `parcelles, cultures, parcelle_cultures, irrigations, stress_seuils, alertes_meteo` (M2) · `maladies, traitements, diagnostics, diagnostic_maladies, conseils` (M3) · `scenarios, resultats` (M4) · `recoltes, depenses, rapports` (M5).

Relations **[P]** : users 1—N exploitations 1—N parcelles ; parcelles N—N cultures (`parcelle_cultures`) ; parcelles 1—N irrigations ; diagnostics N—N maladies (`diagnostic_maladies`) ; maladies 1—N traitements ; scenarios 1—N resultats ; scenarios N—1 parcelles ; recoltes / depenses N—1 `parcelle_cultures` ; rapports N—1 exploitations.
Tables **[X]** (hors présentation, justifiées) : `permissions/role_permissions` (permissions demandées par le brief), `audit_log`, `notifications`, `password_resets`, `parametres`, `stress_seuils`, `alertes_meteo`, `conseils`.
Extension mineure **[X]** : `irrigations.parcelle_culture_id` (optionnel) pour rattacher un apport à une culture précise.

## 8. Identité visuelle **[P]** (diapos 22-23)

Logo : feuille traversée de circuits, points dorés = « donnée → décision ». Couleurs : **Vert #2E7D32** (principal, ~45 %), **Or #F9A825** (action/alertes positives, ~8 %), **Bleu foncé #1B3A57** (menus, tableau de bord, ~17 %), **Blanc #FFFFFF** (~30 %) + fond crème #FAFCEB et teintes sauge. Titres Helvetica Bold. Icônes : goutte, soleil, feuille, barres. Front : gros boutons, peu de texte, barres vert = bon / rouge = à surveiller. Back : sidebar bleue, accent or. Responsive, animations discrètes.

## 9. Exigences de validation (mail de l'enseignante) : **EN ATTENTE**

À compléter dès réception du mail. Points déjà couverts par le workshop et la structure : MVC, authentification, sessions, rôles, Front/Back distincts, hachage, SQLi/XSS/CSRF.

## 10. Plan de développement

1. ✅ Cahier des charges, schéma SQL, données de référence (testés sur MariaDB 10.11)
2. ✅ Socle MVC + sécurité + authentification + identité visuelle + site public (ce livrable)
3. ✅ M1 : gestion des utilisateurs (CRUD, profils, recherche avancée, pagination, activation/désactivation ; 68 tests). ✅ Fonctions agriculteur (CRUD exploitations, annuaire des spécialistes, notifications) et spécialiste (profil professionnel, données agricoles) ajoutées, 72 tests. Reste M1 : matrice des permissions, page d'historique → 4. M2 → 5. M3 → 6. M4 → 7. M5 + tableaux de bord → 8. Données de démonstration, tests, README, finitions (arabe/RTL si validé)
