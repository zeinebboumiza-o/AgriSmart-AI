# AgriSmart AI — Module M3 : Gestion des travaux agricoles

Module de **gestion des travaux agricoles** du projet **AgriSmart AI**. Il permet de planifier les
**activités** menées sur les parcelles, de prévoir les **ressources** nécessaires à chaque activité
et d'enregistrer les **récoltes**. Il comprend un espace **Front Office** (agriculteur) et un espace
**Back Office** (administrateur).

> Le module est développé de façon indépendante puis intégré au projet principal AgriSmart AI.
> Les parcelles et les cultures appartiennent au module d'un autre membre de l'équipe : M3 y fait
> uniquement référence (table `parcelle_cultures`).

---

## Fonctionnalités

### Front Office — espace agriculteur
- **Vue d'ensemble** : prochaine activité, nombre d'activités à venir, dernière récolte, ressources prévues, alerte d'irrigation, récoltes cumulées par parcelle.
- **Mes activités** : liste avec compteurs (planifiées, en cours, terminées, à venir), recherche, filtres (type, statut, parcelle, période) et tri.
- **Mes ressources** : liste des ressources liées aux activités, avec recherche, filtres et tri (nom, type, activité, quantité).
- **Mes récoltes** : liste des récoltes, avec recherche, filtres et tri (date, parcelle, quantité, qualité).

### Back Office — espace administrateur
- **Tableau de bord** : indicateurs globaux, répartition des activités par type et dernières activités.
- **Activités**, **Ressources** et **Récoltes** : gestion complète (**ajouter, modifier, supprimer**) avec validation des formulaires.

### Données gérées

| Entité | Valeurs principales |
|---|---|
| **Activité** | Types : Fertilisation, Irrigation, Traitement, Entretien. Statuts : Planifiée, En cours, Terminée. Liée à une parcelle/culture. |
| **Ressource** | Types : Engrais, Semence, Produit agricole. Quantité nécessaire et unité. Liée à une activité. Référence produit optionnelle. |
| **Récolte** | Quantité et unité, qualité (Excellente, Bonne, Moyenne). Liée à une parcelle/culture et, en option, à une activité. |

---

## Technologies

- **PHP** (architecture MVC : `Model`, `View`, `Controller`)
- **MySQL / MariaDB** via **PDO** (requêtes préparées)
- **HTML / CSS / JavaScript** (feuille de style `app.css` commune au projet, `m3.css` propre au module)
- Serveur local recommandé : **XAMPP** (Apache + MySQL)

---

## Structure du module

```
AgriSmart_M3/
├── agrismart_m3.sql            # Tables du module (activite, ressource, recolte) + données de démonstration
├── config/
│   └── config.php              # Connexion PDO + fonctions utilitaires (h(), ico(), badgeClass(), dateLongue()…)
├── Model/
│   ├── Activite.php
│   ├── Ressource.php
│   └── Recolte.php
├── Controller/
│   ├── ActiviteController.php  # Validation, liste, recherche/tri, ajout, modification, suppression
│   ├── RessourceController.php
│   ├── RecolteController.php
│   └── RechercheHelper.php     # Nettoyage des paramètres de recherche et de tri
├── View/
│   ├── FrontOffice/            # index, mesActivites, mesRessources, mesRecoltes
│   ├── BackOffice/             # dashboard, list / add / update / delete pour chaque entité
│   └── partials/icons.php      # Icônes
└── assets/
    ├── css/                    # app.css, m3.css
    ├── js/app.js
    └── fonts/                  # Licences des polices
```

---

## Base de données

Le module crée **uniquement ses 3 tables** dans la base `agrismart_ai` :

- `activite` (`id_activite`, `type_activite`, `description`, `date_prevue`, `statut`, `id_parcelle_culture`)
- `ressource` (`id_ressource`, `id_activite`, `nom`, `type_ressource`, `quantite_necessaire`, `unite`, `id_produit`)
- `recolte` (`id_recolte`, `id_parcelle_culture`, `id_activite`, `date_recolte`, `quantite`, `unite`, `qualite`)

Relations :
- `activite.id_parcelle_culture` → `parcelle_cultures.id` (module d'un autre membre)
- `recolte.id_parcelle_culture` → `parcelle_cultures.id`
- `ressource.id_activite` → `activite.id_activite`
- `recolte.id_activite` → `activite.id_activite` (facultatif)
- `ressource.id_produit` : référence vers le module des produits, **sans clé étrangère** avant l'intégration.

Pour lire les noms de parcelles, de cultures et d'exploitations, le module s'appuie sur les tables du projet principal :
`parcelle_cultures (id, parcelle_id, culture_id)`, `parcelles (id, nom, exploitation_id)`, `cultures (id, nom)` et `exploitations (id, nom)`.

---

## Installation

### Prérequis
- XAMPP (ou équivalent) avec **Apache** et **MySQL** démarrés
- La base **`agrismart_ai`** déjà créée avec les tables du projet principal (`database/install.sql`), notamment `parcelle_cultures`, `parcelles`, `cultures` et `exploitations`

### Étapes
1. Placer le dossier `AgriSmart_M3` dans `C:\xampp\htdocs\` (ou dans le dossier `modules/` du projet principal).
2. Importer `agrismart_m3.sql` dans phpMyAdmin, **après** les tables du projet principal.
   > ⚠️ Ce script supprime puis recrée les tables `recolte`, `ressource` et `activite`. Les données de démonstration sont insérées uniquement s'il existe déjà des associations parcelle/culture.
3. Vérifier la connexion dans `config/config.php` (par défaut : hôte `localhost`, base `agrismart_ai`, utilisateur `root`, mot de passe vide).
4. Ouvrir les pages dans le navigateur (voir ci-dessous).

---

## Accès aux pages

Avec le dossier placé dans `htdocs\AgriSmart_M3` :

| Espace | Page | URL |
|---|---|---|
| Front Office | Vue d'ensemble | `http://localhost/AgriSmart_M3/View/FrontOffice/index.php` |
| Front Office | Mes activités | `http://localhost/AgriSmart_M3/View/FrontOffice/mesActivites.php` |
| Front Office | Mes ressources | `http://localhost/AgriSmart_M3/View/FrontOffice/mesRessources.php` |
| Front Office | Mes récoltes | `http://localhost/AgriSmart_M3/View/FrontOffice/mesRecoltes.php` |
| Back Office | Tableau de bord | `http://localhost/AgriSmart_M3/View/BackOffice/dashboard.php` |
| Back Office | Activités | `http://localhost/AgriSmart_M3/View/BackOffice/listActivite.php` |
| Back Office | Ressources | `http://localhost/AgriSmart_M3/View/BackOffice/listRessource.php` |
| Back Office | Récoltes | `http://localhost/AgriSmart_M3/View/BackOffice/listRecolte.php` |

Si le module est placé dans le projet principal (`modules/AgriSmart_M3`), ajouter le préfixe du projet,
par exemple `http://localhost/AgriSmartAI_FINAL_FIXED/modules/AgriSmart_M3/View/FrontOffice/index.php`.
Les liens internes du module (menus, formulaires, CSS, JS) s'adaptent automatiquement à son emplacement.

---

## Sécurité et qualité du code

- Requêtes SQL **préparées** (PDO) pour l'ajout, la modification et la suppression.
- Paramètres de recherche et de tri **nettoyés** (`RechercheHelper`) : valeurs autorisées en liste blanche, aucune valeur de l'utilisateur dans `ORDER BY`.
- **Validation côté serveur** des champs obligatoires et des nombres positifs.
- Affichage protégé contre les injections HTML (fonction `h()`).

---

## Intégration avec le projet principal

- Le module s'intègre au projet AgriSmart AI sous `modules/AgriSmart_M3`.
- Les tables des **parcelles** et des **cultures** sont fournies par le module d'un autre membre de l'équipe et doivent exister avant l'import de `agrismart_m3.sql`.
- La référence `ressource.id_produit` permettra de lier une ressource à un produit du module correspondant, une fois ce module intégré.

---

## Licence

Les polices incluses dans `assets/fonts/` sont distribuées sous licence **SIL Open Font License** (voir les fichiers `OFL-*.txt`).
