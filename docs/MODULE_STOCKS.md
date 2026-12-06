# Module « Gestion des stocks et des intrants agricoles »

Espace **agriculteur** : menu **Gestion des stocks** → `index.php?action=stocks_dashboard`.

| Entité | Attributs | Table |
|---|---|---|
| Intrant | idIntrant (PK), nomIntrant, catégorie, unité, description (+ `user_id` propriétaire) | `intrants` |
| Stock | idStock (PK), quantitéDisponible, seuilAlerte, dateMiseAJour, idIntrant (FK), idExploitation (FK) | `stocks` |

Relations : Intrant (1,N) Stock · Exploitation (1,N) Stock. Un seul stock par couple (exploitation, intrant).
`user_id` a été ajouté à `intrants` : sans lui, un catalogue partagé permettrait à un agriculteur de modifier ou supprimer l'intrant d'un autre.

## Installation
- **Base neuve** : `database/install.sql` (tables incluses).
- **Base existante** : `database/upgrade_stocks.sql` (rejouable, ne touche aucune table existante).
- **Démo** : `database/seed_demo_stocks.sql` (après `demo_data.sql`).

## Pages et routes (accès `role:agriculteur`)
| Route | Rôle |
|---|---|
| `stocks_dashboard` | KPI (intrants, stocks, faibles, ruptures), alertes, répartition par exploitation |
| `stocks`, `stock_create`, `stock_edit`, `stock_adjust`, `stock_delete` | CRUD des stocks + ajout rapide de quantité (filtres : intrant, exploitation, état) |
| `intrants`, `intrant_create`, `intrant_edit`, `intrant_delete` | CRUD des intrants (recherche par nom, filtre par catégorie) |

## Alertes
- `quantité = 0` → **rupture** ; `quantité <= seuil` → **stock faible** ; sinon **normal** (`Stock::computeStatut`).
- Visibles : bandeau sur la liste, KPI et liste d'alertes du tableau de bord, pastille sur le menu, notification (type `systeme`, une seule fois à chaque aggravation de l'état).

## Sécurité et intégrité
PDO + requêtes préparées, CSRF sur tous les POST, sortie échappée (`e()`), validation serveur (quantités ≥ 0, 2 décimales max).
Chaque requête est filtrée par `exploitations.user_id` / `intrants.user_id` : on ne lit, modifie ou supprime que ses propres stocks, et un stock ne peut relier que **ses** exploitation et intrant.
Un intrant utilisé dans un stock ne peut être supprimé (ni changer d'unité) ; une exploitation qui a des stocks ne peut pas être supprimée (`ExploitationC::delete`).
Contraintes SQL : FK, `UNIQUE (exploitation, intrant)`, `CHECK (quantité >= 0, seuil >= 0)`.

## Tests
`tests/run_tests_stocks.sh` (base installée + `demo_data.sql` + `seed_demo_stocks.sql`).

## Lien avec le module « Travaux » (M3)
La table `ressource` de M3 décrit les besoins d'**une activité** ; elle ne gère pas de quantités en stock par exploitation. Les deux modules sont indépendants (aucune table ni page de M3 modifiée).
