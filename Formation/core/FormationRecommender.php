<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Recommandations de formations basées sur les DONNÉES RÉELLES de l'agriculteur :
 * exploitations, parcelles (sol, irrigation, source d'eau), cultures en cours, observations de santé récentes, gouvernorat.
 * Ce sont des règles agronomiques explicites et expliquées : ce n'est PAS de l'intelligence artificielle.
 */
class FormationRecommender
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
    }

    /** Profil agricole d'un utilisateur, lu dans les tables existantes. */
    public function profile(int $userId): array
    {
        $u = $this->db->prepare('SELECT gouvernorat FROM users WHERE id = :u');
        $u->execute(['u' => $userId]);
        $gouv = (string) $u->fetchColumn();

        $e = $this->db->prepare('SELECT id, nom, gouvernorat FROM exploitations WHERE user_id = :u');
        $e->execute(['u' => $userId]);
        $expl = $e->fetchAll();

        $p = $this->db->prepare(
            "SELECT p.id, p.nom, p.type_sol, p.source_eau, p.methode_irrigation, p.exploitation_id
             FROM parcelles p JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND p.statut = 'active'"
        );
        $p->execute(['u' => $userId]);
        $parcelles = $p->fetchAll();

        $c = $this->db->prepare(
            "SELECT pc.parcelle_id, c.id AS culture_id, c.nom, c.categorie, p.nom AS parcelle
             FROM parcelle_cultures pc
             JOIN cultures c ON c.id = pc.culture_id
             JOIN parcelles p ON p.id = pc.parcelle_id
             JOIN exploitations e ON e.id = p.exploitation_id
             WHERE e.user_id = :u AND pc.statut = 'en_cours'"
        );
        $c->execute(['u' => $userId]);
        $cultures = $c->fetchAll();

        $o = $this->db->prepare("SELECT COUNT(*) FROM observations WHERE user_id = :u AND date_observation >= (CURDATE() - INTERVAL 90 DAY)");
        $o->execute(['u' => $userId]);

        return ['gouvernorat' => $gouv, 'exploitations' => $expl, 'parcelles' => $parcelles, 'cultures' => $cultures, 'observations' => (int) $o->fetchColumn()];
    }

    /**
     * @param array[] $formations lignes de formations (avec id, categorie, sols_cibles, irrigations_cibles, gouvernorat, titre)
     * @return array<int,array{score:int,reasons:string[]}> indexé par id de formation, score >= 3 uniquement
     */
    public function score(array $formations, array $profile): array
    {
        $ids = array_map(fn($f) => (int) $f['id'], $formations);
        $targets = [];
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = $this->db->prepare("SELECT formation_id, culture_id FROM formation_cultures WHERE formation_id IN ($in)");
            $st->execute($ids);
            foreach ($st->fetchAll() as $r) {
                $targets[(int) $r['formation_id']][(int) $r['culture_id']] = true;
            }
        }
        $methodes = ['goutte_a_goutte' => 'au goutte-à-goutte', 'aspersion' => 'par aspersion', 'gravitaire' => 'par irrigation gravitaire', 'aucune' => 'sans irrigation (pluvial)'];
        $sols = ['sableux' => 'sableux', 'limoneux' => 'limoneux', 'argileux' => 'argileux', 'calcaire' => 'calcaire', 'autre' => 'particulier'];
        $out = [];

        foreach ($formations as $f) {
            $id = (int) $f['id'];
            $cat = (string) $f['categorie'];
            $score = 0;
            $why = [];

            // 1. Cultures ciblées par la formation et présentes sur les parcelles de l'agriculteur
            $matched = [];
            foreach ($profile['cultures'] as $c) {
                if (isset($targets[$id][(int) $c['culture_id']])) {
                    $matched[$c['nom']] = $c['parcelle'];
                }
            }
            if ($matched) {
                $score += 6 + 2 * (count($matched) - 1);
                $parts = [];
                foreach (array_slice($matched, 0, 3, true) as $cn => $pn) { $parts[] = mb_strtolower($cn) . ' (parcelle « ' . $pn . ' »)'; }
                $why[] = 'Elle concerne ' . (count($matched) > 1 ? 'vos cultures' : 'votre culture') . ' : ' . implode(', ', $parts) . '.';
            } else {
                // 2. Affinité de catégorie avec les familles de cultures en cours
                $fam = array_unique(array_column($profile['cultures'], 'categorie'));
                $affin = ['oliviers' => ['arboriculture'], 'maraichage' => ['maraichage'], 'fertilisation' => ['cereale', 'maraichage', 'arboriculture']];
                if (isset($affin[$cat]) && array_intersect($affin[$cat], $fam)) {
                    $score += 4;
                    $why[] = $cat === 'oliviers' ? 'Vous cultivez des arbres fruitiers (arboriculture) sur vos parcelles.'
                        : ($cat === 'maraichage' ? 'Vous avez des cultures maraîchères en cours.' : 'Vous avez des cultures en cours dont la fertilisation conditionne le rendement.');
                }
            }

            // 3. Irrigation
            if ($cat === 'irrigation' && $profile['parcelles']) {
                foreach ($profile['parcelles'] as $p) {
                    if (in_array($p['methode_irrigation'], ['gravitaire', 'aspersion'], true)) {
                        $score += 4;
                        $why[] = 'Votre parcelle « ' . $p['nom'] . ' » est irriguée ' . $methodes[$p['methode_irrigation']] . ' : un réglage plus précis peut réduire la consommation d\'eau.';
                        break;
                    }
                }
                if (!array_filter($why, fn($w) => str_contains($w, 'irriguée'))) {
                    foreach ($profile['parcelles'] as $p) {
                        if ($p['methode_irrigation'] === 'goutte_a_goutte') {
                            $score += 2;
                            $why[] = 'Votre parcelle « ' . $p['nom'] . ' » utilise le goutte-à-goutte : apprenez à le piloter selon le stade de la culture.';
                            break;
                        }
                    }
                }
                foreach ($profile['parcelles'] as $p) {
                    if ($p['source_eau'] === 'pluvial' || $p['methode_irrigation'] === 'aucune') {
                        $score += 2;
                        $why[] = 'La parcelle « ' . $p['nom'] . ' » dépend de la pluie : l\'irrigation de complément y est un levier de rendement.';
                        break;
                    }
                }
            }

            // 4. Sol
            if ($cat === 'sol' && $profile['parcelles']) {
                foreach ($profile['parcelles'] as $p) {
                    if (in_array($p['type_sol'], ['sableux', 'calcaire', 'argileux'], true)) {
                        $score += $p['type_sol'] === 'argileux' ? 2 : 4;
                        $why[] = 'Votre parcelle « ' . $p['nom'] . ' » est en sol ' . $sols[$p['type_sol']] . ' : sa fertilité et sa rétention d\'eau demandent une attention particulière.';
                        break;
                    }
                }
            }

            // 5. Sols et méthodes d'irrigation explicitement visés par la formation
            $fs = array_filter(explode(',', (string) ($f['sols_cibles'] ?? '')));
            if ($fs) {
                foreach ($profile['parcelles'] as $p) {
                    if (in_array($p['type_sol'], $fs, true) && $cat !== 'sol') {
                        $score += 2;
                        $why[] = 'Elle est conçue pour les sols ' . $sols[$p['type_sol']] . ', comme celui de « ' . $p['nom'] . ' ».';
                        break;
                    }
                }
            }
            $fi = array_filter(explode(',', (string) ($f['irrigations_cibles'] ?? '')));
            if ($fi && count($fi) < 4 && $cat !== 'irrigation') {
                foreach ($profile['parcelles'] as $p) {
                    if (in_array($p['methode_irrigation'], $fi, true)) {
                        $score += 1;
                        $why[] = 'Elle s\'adresse aux parcelles irriguées ' . $methodes[$p['methode_irrigation']] . '.';
                        break;
                    }
                }
            }

            // 6. Santé des cultures : observations récentes
            if ($cat === 'maladies' && $profile['observations'] > 0) {
                $score += 4;
                $why[] = 'Vous avez enregistré ' . $profile['observations'] . ' observation' . ($profile['observations'] > 1 ? 's' : '') . ' de santé des cultures ces 90 derniers jours.';
            }

            // 7. Proximité
            if (!empty($f['gouvernorat'])) {
                $mine = array_unique(array_filter(array_merge([$profile['gouvernorat']], array_column($profile['exploitations'], 'gouvernorat'))));
                if (in_array($f['gouvernorat'], $mine, true)) {
                    $score += 2;
                    $why[] = 'Elle a lieu à ' . $f['gouvernorat'] . ', dans votre gouvernorat.';
                }
            }

            if ($score >= 3 && $why) {
                $out[$id] = ['score' => $score, 'reasons' => array_slice($why, 0, 3)];
            }
        }
        return $out;
    }
}
