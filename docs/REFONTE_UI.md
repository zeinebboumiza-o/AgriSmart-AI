# AgriSmart AI : refonte UI/UX et espaces par rôle

Ce document liste ce qui a changé, fichier par fichier, ce qui a été vérifié, et ce qui reste à faire côté backend.
Base de départ : `AgriSmartAI_FINAL_v2` (backend identique à la v1 ; seules les vues, le CSS, le JS et 2 images différaient).

## 1. Installation / mise à jour

| Situation | À exécuter dans phpMyAdmin > SQL |
|---|---|
| Installation neuve | `schema.sql` puis `seed.sql` (+ `seed_demo_roles.sql`, `seed_demo_users.sql` en option) : la table `consultations` est déjà dans `schema.sql`. |
| Base déjà installée | **uniquement** `database/upgrade_redesign.sql` (idempotent, ajoute la table `consultations`, ne modifie aucune table existante). |

Aucune autre étape : pas de dépendance, pas de CDN (la CSP `default-src 'self'` est conservée), polices auto-hébergées.

## 2. Direction artistique (commune aux 5 espaces)

- **Couleurs** : vert forêt (`--forest-*`, principal), vert feuille `--leaf` (accents), crème/beige (fonds), or `--gold` (chaleur, actions), bleu eau `--water` (tout ce qui touche à l'irrigation), violet doux pour l'administrateur.
- **Typographies** : *DM Sans* (texte et titres) + *Lora italique* pour les mots d'accent (« réponses », « Votre terre vous attend »). Fichiers WOFF sous licence OFL dans `public/assets/fonts/`.
- **Composants partagés** : boutons (`.btn-primary/gold/ghost/outline/soft`), cartes (`.card`, `.kpi`), badges, tableaux, formulaires, listes d'activité (`.feed`), raccourcis, états vides explicites (`.empty-state`).
- **Animations** (toutes désactivées si l'utilisateur demande la réduction des mouvements) : apparition progressive des sections, compteurs animés, tracé progressif des courbes, anneaux et barres qui se remplissent, survol des cartes, micro-interactions sur les icônes, transitions douces entre pages (View Transitions), île du hero en lévitation + parallaxe au pointeur.
- **Graphiques** : générés côté serveur en SVG (`chart_line`, `chart_donut`, `chart_hbars` dans `core/helpers.php`), donc compatibles CSP et sans bibliothèque externe ; infobulles au survol via `app.js`.

## 3. Fichiers modifiés ou créés

### Base de données
| Fichier | Changement |
|---|---|
| `database/upgrade_redesign.sql` (nouveau) | Table `consultations` (demande d'avis agriculteur → expert). |
| `database/schema.sql` | Même table ajoutée en fin de schéma pour les installations neuves. Aucune table existante modifiée. |

### Backend
| Fichier | Changement |
|---|---|
| `controllers/AuthC.php` | **Connexion par profil** : le formulaire envoie `role` (agriculteur / specialiste / admin) ; après vérification du mot de passe, le rôle choisi doit être **égal au rôle enregistré en base**, sinon refus explicite + entrée `login_role_mismatch` dans `audit_log`. Redirection inchangée vers le tableau de bord du rôle. **Inscription expert** : profil professionnel obligatoire, compte créé **suspendu**, admins notifiés ; message d'attente à la connexion. Le reste (CSRF, anti brute-force, reset, sessions) est intact. |
| `controllers/ConsultationC.php` (nouveau) | Module Demandes & consultations : création, suivi et clôture (agriculteur) ; file, prise en charge, réponse + recommandations, historique (expert). Anti-IDOR (404), POST + CSRF, validations serveur, notifications, journalisation. |
| `controllers/AdminC.php` (nouveau) | Exploitations (liste + fiche), experts (validation des inscriptions), supervision et réattribution des consultations, alertes météo + diffusion de notifications, rapports & statistiques, paramètres (table `parametres`). |
| `controllers/DashboardC.php` | Trois tableaux de bord enrichis (KPI, courbes, répartitions, activité récente, notifications, raccourcis), uniquement à partir de données réelles. |
| `controllers/HomeC.php` | Compteurs « en direct » de la page d'accueil (agriculteurs, exploitations, hectares, experts) calculés depuis MySQL. |
| `core/BaseController.php` | `navBadges()` : pastilles des menus (experts à valider, demandes en attente). |
| `core/helpers.php` | Libellé « Expert agricole », dates en français, `time_ago`, graphiques SVG, libellés des consultations et du journal, `illustration()` (prend automatiquement une version `@2x`). |
| `routes/routes.php` | 18 routes ajoutées, toutes protégées par **rôle** (`role:agriculteur`, `role:specialiste`, `role:admin`) ou par permission (`perm:settings.manage`). |

### Vues
| Fichier | Changement |
|---|---|
| `views/layouts/public.php` | En-tête vitré, menu (Accueil, Fonctionnalités, Comment ça marche, Pour qui ?, À propos), pied de page professionnel. |
| `views/layouts/app.php` | **Agriculteur** : barre de navigation horizontale + contenu pleine largeur. **Admin/Expert** : barre latérale (d'après le modèle fourni) + barre supérieure (recherche, notifications, avatar, nom et rôle, menu profil déroulant). Menus filtrés selon le rôle. |
| `views/front/home.php` | Hero retravaillé, cartes fonctionnalités, statistiques animées (FAO + compteurs réels), 6 modules avec statut *Disponible / Bientôt* calculé automatiquement selon les routes existantes, « Comment ça marche », avantages + ODD, « Pour qui ? » (3 profils), bandeau final. |
| `views/auth/*.php` | Connexion avec **3 cartes de profil**, inscription Agriculteur / Expert, pages mot de passe harmonisées. |
| `views/front/dashboard.php` | Tableau de bord agriculteur large en 12 colonnes. |
| `views/admin/*.php`, `views/consultations/*.php` | Pages des espaces Admin et Expert (11 nouvelles vues + 2 tableaux de bord refaits). |
| `views/partials/icons.php`, `nav.php` | Jeu d'icônes homogène (identifiants historiques conservés) ; menus par espace. |
| `views/specialists/directory.php` | Bouton « Demander un avis » sur chaque expert disponible. |

Les autres vues (utilisateurs, exploitations, profil, notifications, données agricoles…) n'ont pas été réécrites : elles héritent automatiquement du nouveau style.

### Front
`public/assets/css/app.css` (réécrit, toutes les classes utilisées par les vues existantes sont conservées), `public/assets/js/app.js` (contrôle de saisie existant conservé tel quel), `public/assets/fonts/` (nouveau).

## 4. Fonctionnalités absentes du backend (identifiées, non inventées)

| Besoin exprimé | État | Traitement retenu |
|---|---|---|
| Demandes / consultations agriculteur → expert | **N'existait pas** (aucune table) | Ajouté : table `consultations` + `ConsultationC` (ajout pur, aucune table modifiée). |
| Inscription des experts | Interdite par la règle « rôle forcé agriculteur » | Ajoutée **sans auto-promotion** : compte suspendu jusqu'à validation par un admin. |
| Gestion des exploitations par l'admin | Aucune route admin | Ajoutée en lecture (liste filtrable + fiche). |
| Paramètres de la plateforme | Table `parametres` présente, aucune interface | Ajoutée (édition validée et journalisée). |
| Parcelles, cultures, irrigation, diagnostic, simulateur, récoltes (M2–M5) | Tables présentes, **contrôleurs non développés** | Non développés ici (modules des autres membres). Les tableaux de bord lisent déjà ces tables et affichent un état vide explicite ; les liens de menu et les badges « Disponible » apparaîtront **automatiquement** dès que les routes `parcelles`, `irrigations`, `diagnostics`, `simulateur`, `rapports`… seront ajoutées. |
| Témoignages d'utilisateurs | Aucun témoignage réel | Remplacés par « Pour qui ? » (présentation des 3 profils) : afficher de faux avis nuirait à la crédibilité. À remplacer par de vrais retours quand il y en aura. |

## 5. Illustrations

Les deux rendus 3D existants (`hero-island.jpg`, `auth-plant.jpg`) sont conservés, car ils portent l'identité visuelle. Leur intégration est retravaillée : fondu dans le fond, halo, anneaux lumineux animés, pastilles flottantes, ombre portée, lévitation et parallaxe.
Ces fichiers ne font que 680 px de large. Pour une netteté maximale sur écrans haute densité, déposer une version deux fois plus grande nommée **`hero-island@2x.jpg`** / **`auth-plant@2x.jpg`** dans `public/assets/img/` : elle est utilisée automatiquement (`srcset`), sans modifier le code.

## 6. Tests

| Suite | Contrôles |
|---|---|
| `tests/run_tests.sh` | 34 (authentification et sécurité) |
| `tests/run_tests_m1.sh` | 68 (gestion des utilisateurs) |
| `tests/run_tests_roles.sh` | 72 (fonctions agriculteur / spécialiste) |
| `tests/run_tests_redesign.sh` (nouveau) | 90 (profil à la connexion, inscription expert, cloisonnement des espaces, cycle complet d'une consultation, pages et actions admin, tableaux de bord) |

Les 3 suites existantes envoient désormais le profil à la connexion (lu en base par leur fonction `login()`).
**À relancer sous XAMPP/MySQL** : pendant la refonte, faute de serveur MySQL, les suites ont été exécutées sur une copie SQLite de la base. Résultat : 261/264, les 3 écarts étant identiques à ceux de la version d'origine dans ce même environnement (format décimal `12.50` et échappement `LIKE` propres à MySQL).

## 7. Version 2 : modèle « Chaque domaine, compris. » (site public + authentification)

Reproduction du modèle fourni en vidéo (prévisualisation Lovable), intégrée au projet PHP existant.

| Fichier | Rôle |
|---|---|
| `public/assets/css/landing.css` (nouveau) | Styles du modèle : fond crème à arcs concentriques, barre de navigation flottante, tuiles colorées, sections sombres, connexion/inscription en deux panneaux. Chargé uniquement par le layout public. |
| `views/partials/farm-iso.php` (nouveau) | Illustration isométrique de la ferme en **SVG** (parcelles, rivière, serre, arbres, capteurs, drone), nette à toutes les tailles, animée en CSS. |
| `views/partials/auth-side.php` (nouveau) | Panneau sombre gauche des pages connexion / inscription / mot de passe. |
| `views/layouts/public.php` | Barre flottante (Fonctionnalités, Comment ça marche, IA, Avantages, Se connecter, Commencer) et pied de page du modèle ; pages d'authentification en plein écran sans barre. |
| `views/front/home.php` | Hero, « La plateforme » (tuiles), « Comment ça marche » + 3 espaces de travail, « L'intelligence » (feuille analysée), chiffres, « Pourquoi c'est important », citations, appel final. |
| `views/auth/*.php` | Connexion (3 profils, bouton « Se connecter en tant qu'… »), inscription (Nom complet, Région, Courriel, mots de passe), mot de passe oublié / nouveau. |
| `controllers/AuthC.php` | Accepte le champ « Nom complet » (découpé en prénom / nom) et **génère le nom d'utilisateur** à partir du courriel (suffixe unique si déjà pris). L'ancien formulaire reste accepté. |
| `public/assets/fonts/` | Cardo (titres), Anonymous Pro (libellés), licences OFL incluses. |
| `public/assets/css/app.css`, `views/layouts/app.php` | Espaces connectés harmonisés : même logo, titres en Cardo, verts plus profonds, accents vert citron. |

Écarts volontaires par rapport au modèle :
- **« Intrigue »** (traduction automatique de *plot*) remplacé par **« parcelle »** : « De la parcelle aux décisions prises avec assurance », « Surveillez chaque parcelle ».
- **Carte « Administrateur » de l'inscription** : affichée mais désactivée, car un administrateur ne peut pas s'inscrire lui-même (règle de sécurité du projet).
- **Encadrés « Mode démo »** du modèle : remplacés par des informations réelles (vérification du profil, validation des experts), puisque l'application a un vrai backend.
- **Citations** : conservées à l'identique mais présentées comme « Scénario d'usage » ; ce ne sont pas des témoignages de clients réels.
- **« 23 »** (capture d'une animation du compteur dans la vidéo) affiché **« 24/7 »**.

Tests : `tests/run_tests_redesign.sh` passe à 92 contrôles (inscription via « Nom complet » et génération du nom d'utilisateur).
