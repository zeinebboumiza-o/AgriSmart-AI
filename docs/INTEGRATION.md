# Gestion des stocks : fichiers à ajouter / lignes à insérer

Ce dossier contient **uniquement** le module « Gestion des stocks et des intrants ».
1. Copier les dossiers `controllers/`, `models/`, `views/`, `public/`, `database/`, `docs/`, `tests/` à la racine du projet (ce sont tous des **nouveaux** fichiers : aucun fichier existant n'est écrasé).
2. Importer `database/upgrade_stocks.sql` (puis, en option, `database/seed_demo_stocks.sql`).
3. Ajouter les lignes suivantes dans les fichiers partagés du projet (ne pas les remplacer en entier) :

## routes/routes.php
```php
'stocks_dashboard' => ['StockC', 'dashboard', 'role:agriculteur'],
'stocks'           => ['StockC', 'index', 'role:agriculteur'],
'stock_create'     => ['StockC', 'create', 'role:agriculteur'],
'stock_edit'       => ['StockC', 'edit', 'role:agriculteur'],
'stock_adjust'     => ['StockC', 'adjust', 'role:agriculteur'],
'stock_delete'     => ['StockC', 'delete', 'role:agriculteur'],
'intrants'         => ['IntrantC', 'index', 'role:agriculteur'],
'intrant_create'   => ['IntrantC', 'create', 'role:agriculteur'],
'intrant_edit'     => ['IntrantC', 'edit', 'role:agriculteur'],
'intrant_delete'   => ['IntrantC', 'delete', 'role:agriculteur'],
'admin_stocks_dashboard' => ['StockC', 'adminDashboard', 'role:admin'],
'admin_stocks'           => ['StockC', 'adminIndex', 'role:admin'],
'admin_intrants'         => ['IntrantC', 'adminIndex', 'role:admin'],
```

## views/partials/nav.php
Menu agriculteur : `['stocks_dashboard', 'Gestion des stocks', 'box'],`
Menu admin : `['admin_stocks_dashboard', 'Gestion des stocks', 'box'],`

## views/layouts/app.php (tableau des pages « filles » du menu)
```php
'stocks' => 'stocks_dashboard', 'stock_create' => 'stocks_dashboard', 'stock_edit' => 'stocks_dashboard',
'intrants' => 'stocks_dashboard', 'intrant_create' => 'stocks_dashboard', 'intrant_edit' => 'stocks_dashboard',
```

## views/partials/icons.php (icône « box »)
```html
<symbol id="i-box" viewBox="0 0 24 24"><path d="M3.500 7.500 12 3l8.500 4.500v9L12 21l-8.500-4.500v-9Z"/><path d="m3.500 7.500 8.500 4.500 8.500-4.500M12 12v9"/></symbol>
```

## core/helpers.php
Ajouter les fonctions `qty_fr()`, `stock_statut_label()`, `stock_statut_badge()` (voir `core/helpers.php` du projet complet) et, dans la table des libellés d'audit, les entrées `intrant_create/update/delete` et `stock_create/update/adjust/delete`.

## core/BaseController.php
Dans `navBadges()` : `... + $this->navBadgesStocks();` puis ajouter la méthode privée `navBadgesStocks()` (pastille = nombre de stocks avec `quantite_disponible <= seuil_alerte` pour l'agriculteur connecté).

## controllers/ExploitationC.php (méthode `delete`)
Avant le `DELETE FROM exploitations`, refuser la suppression si `SELECT COUNT(*) FROM stocks WHERE id_exploitation = :e` est > 0.

## database/install.sql
Ajouter `DROP TABLE IF EXISTS stocks; DROP TABLE IF EXISTS intrants;` avec les autres DROP, et le contenu de `upgrade_stocks.sql` (les 2 `CREATE TABLE`) avant les données initiales.
