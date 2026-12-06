# Module M2 — Parcelles, cultures & irrigation (Hamza Dridi)

Entités liées : **Parcelle ↔ ParcelleCulture ↔ Culture** (+ `irrigations`). Aucune modification de la base : les tables
`parcelles`, `cultures`, `parcelle_cultures`, `irrigations` et les permissions `parcelles.manage_own`,
`irrigation.manage_own`, `cultures.catalog.manage` existaient déjà dans `database/install.sql`.

| Couche | Fichiers |
|---|---|
| Modèle | `models/Parcelle.php`, `Culture.php`, `ParcelleCulture.php`, `Irrigation.php` |
| Contrôleur | `controllers/ParcelleC.php` (parcelles + cultures de la parcelle), `IrrigationC.php`, `CultureC.php` (catalogue admin) |
| Vue | `views/parcelles/*`, `views/irrigations/*`, `views/cultures/*`, `views/partials/m2_select.php` |
| Routes | bloc « Module M2 » à la fin de `routes/routes.php` (`parcelles`, `irrigations`, `cultures_admin`… : liens déjà présents dans `views/partials/nav.php`) |

Règles : propriété vérifiée (une parcelle appartient à une exploitation de l'utilisateur), CSRF sur tout POST, requêtes préparées,
somme des surfaces cultivées ≤ surface de la parcelle, récolte prévue ≥ semis, irrigation réalisée non datée dans le futur,
coût vide = volume × `prix_eau_dt_m3`, culture du catalogue non supprimable si utilisée (désactivation possible).
