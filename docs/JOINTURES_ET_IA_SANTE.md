# Module Santé des cultures : jointures et métier IA (fiche de révision)

## 1. La relation
Observation (1) ──< Conseil (N) : une observation reçoit plusieurs conseils, un conseil appartient à une seule observation.
Clé étrangère : `conseils.observation_id → observations.id` (ON DELETE CASCADE).
Mon module est relié au module Parcelles (Hamza) : `observations.parcelle_culture_id → parcelle_cultures.id`.

## 2. Où sont les jointures dans le code
| Où | Requête | Ce qu'elle affiche |
|---|---|---|
| `ConseilC::listeConseilsAvecObservation()` | conseils JOIN observations JOIN parcelle_cultures JOIN cultures JOIN parcelles | page **Mes conseils** : chaque conseil avec la date, la culture, la parcelle et le statut de son observation |
| `ConseilC::listeObservationsPourSelect()` | observations JOIN parcelle_cultures JOIN cultures JOIN parcelles JOIN users | liste déroulante du formulaire **Ajouter un conseil** (choix de la clé étrangère) et filtre de **Mes conseils** |
| `ConseilC::listeConseils()` | conseils JOIN users JOIN observations … | conseils d'une observation (page de l'observation) |
| `ObservationC::listeObservations()` | observations JOIN parcelle_cultures JOIN cultures JOIN parcelles JOIN exploitations JOIN users | liste des observations |
| `ObservationC::listeMaladiesAvecTraitements()` | maladies LEFT JOIN traitements | pré-diagnostic IA |

## 3. « Le site se met à jour après un ajout ou une suppression »
- Un agriculteur ajoute une observation → elle apparaît tout de suite dans la liste déroulante de l'expert (la liste est lue en base à chaque affichage).
- Un expert ajoute un conseil → le statut de l'observation passe de « Ouverte » à « Conseillée » (`recalculerStatut`), le nombre de conseils augmente.
- Un expert supprime son conseil → le statut redevient « Ouverte ».
- Une observation est supprimée (admin) → ses conseils disparaissent aussi (ON DELETE CASCADE).
- Hamza supprime une culture d'une parcelle → les observations liées disparaissent (CASCADE).

## 4. Métier avancé IA : pré-diagnostic automatique
`ObservationC::prediagnostic()` = petit **système expert** (IA à base de règles).
Base de connaissances : tables `maladies` (23 maladies) et `traitements` (`database/upgrade_maladies_ia.sql`).
1. Lire les symptômes cochés, la description et la culture de l'observation.
2. Écarter les maladies qui citent d'autres cultures mais pas celle observée (ex. un virus de la tomate pour du blé).
3. Pour chaque maladie restante : +2 par symptôme retrouvé, +2 si la culture est citée, +1 par mot important commun avec la description (3 au maximum).
4. Garder les 3 meilleures maladies, transformer les scores en pourcentages.
5. Priorité **urgente** si pourriture, insectes, flétrissement ou moisissure, ou au moins 3 symptômes.
6. Afficher le traitement de la maladie n°1 (jointure maladies ↔ traitements).
Affiché sur la page d'une observation (agriculteur, expert, admin).
