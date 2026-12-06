<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/formations_helpers.php';

/**
 * Statistiques du module Formations. Toutes les valeurs sont calculées dans MySQL, aucune donnée fictive.
 *
 * Règles de périmètre (affichées dans l'interface) :
 *  - les INSCRIPTIONS sont filtrées sur leur date de dépôt (inscriptions_formations.created_at) ;
 *  - les FORMATIONS sont filtrées sur leur date de début ;
 *  - places occupées = demandes « en attente » + « confirmées » ; taux de remplissage = places occupées / capacité maximale ;
 *  - participants = agriculteurs distincts ayant au moins une inscription confirmée ;
 *  - les graphiques de demande (popularité, gouvernorats, domaines) excluent les inscriptions annulées.
 */
class FormationStats
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
    }

    /** Période demandée -> ['code','from','to','label'] (from/to null = pas de borne). */
    public static function period(array $get): array
    {
        $code = is_string($get['periode'] ?? null) ? $get['periode'] : 'year';
        $today = date('Y-m-d');
        $d = static fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
        switch ($code) {
            case 'today':
                return ['code' => 'today', 'from' => $today . ' 00:00:00', 'to' => $today . ' 23:59:59', 'label' => 'Aujourd\'hui', 'du' => '', 'au' => ''];
            case 'week':
                $mon = date('Y-m-d', strtotime('monday this week'));
                return ['code' => 'week', 'from' => $mon . ' 00:00:00', 'to' => date('Y-m-d', strtotime($mon . ' +6 day')) . ' 23:59:59', 'label' => 'Cette semaine', 'du' => '', 'au' => ''];
            case 'month':
                return ['code' => 'month', 'from' => date('Y-m-01') . ' 00:00:00', 'to' => date('Y-m-t') . ' 23:59:59', 'label' => 'Ce mois', 'du' => '', 'au' => ''];
            case 'all':
                return ['code' => 'all', 'from' => null, 'to' => null, 'label' => 'Depuis le début', 'du' => '', 'au' => ''];
            case 'custom':
                $du = $d($get['du'] ?? ''); $au = $d($get['au'] ?? '');
                if ($du !== '' && $au !== '' && $du > $au) { [$du, $au] = [$au, $du]; }
                if ($du !== '' || $au !== '') {
                    $lbl = ($du !== '' ? 'du ' . fm_date($du) : '') . ($du !== '' && $au !== '' ? ' ' : '') . ($au !== '' ? 'au ' . fm_date($au) : '');
                    return ['code' => 'custom', 'from' => $du !== '' ? $du . ' 00:00:00' : null, 'to' => $au !== '' ? $au . ' 23:59:59' : null, 'label' => ucfirst($lbl), 'du' => $du, 'au' => $au];
                }
                // pas de dates valides : retombe sur l'année
            default:
                return ['code' => 'year', 'from' => date('Y-01-01') . ' 00:00:00', 'to' => date('Y-12-31') . ' 23:59:59', 'label' => 'Cette année', 'du' => '', 'au' => ''];
        }
    }

    /** Fragment SQL de plage de dates + paramètres. */
    private function range(string $col, array $per, string $px): array
    {
        $c = []; $p = [];
        if ($per['from']) { $c[] = "$col >= :{$px}f"; $p["{$px}f"] = $per['from']; }
        if ($per['to']) { $c[] = "$col <= :{$px}t"; $p["{$px}t"] = $per['to']; }
        return [$c ? ' AND ' . implode(' AND ', $c) : '', $p];
    }

    private function rows(string $sql, array $p = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function kpis(array $per): array
    {
        [$ri, $pi] = $this->range('i.created_at', $per, 'a');
        [$rf, $pf] = $this->range('f.date_debut', $per, 'b');
        $i = $this->rows(
            "SELECT COUNT(*) AS total, COALESCE(SUM(i.statut='en_attente'),0) AS attente, COALESCE(SUM(i.statut='confirmee'),0) AS confirmees,
                    COALESCE(SUM(i.statut='refusee'),0) AS refusees, COALESCE(SUM(i.statut='annulee'),0) AS annulees,
                    COUNT(DISTINCT CASE WHEN i.statut='confirmee' THEN i.user_id END) AS participants
             FROM inscriptions_formations i WHERE 1=1 $ri", $pi
        )[0];
        $f = $this->rows(
            "SELECT COUNT(*) AS total, COALESCE(SUM(f.statut_publication='publiee'),0) AS publiees,
                    COALESCE(SUM(f.statut_publication='publiee' AND f.date_fin < NOW()),0) AS terminees,
                    AVG(CASE WHEN f.statut_publication='publiee' THEN LEAST(100, 100 * (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id=f.id AND x.statut IN ('en_attente','confirmee')) / f.capacite_max) END) AS remplissage
             FROM formations f WHERE f.archived_at IS NULL $rf", $pf
        )[0];
        return [
            'formations' => (int) $f['total'], 'publiees' => (int) $f['publiees'], 'terminees' => (int) $f['terminees'],
            'remplissage' => $f['remplissage'] === null ? null : round((float) $f['remplissage'], 1),
            'inscriptions' => (int) $i['total'], 'attente' => (int) $i['attente'], 'confirmees' => (int) $i['confirmees'],
            'refusees' => (int) $i['refusees'], 'annulees' => (int) $i['annulees'], 'participants' => (int) $i['participants'],
        ];
    }

    /** Évolution : quotidienne si la période ≤ 62 jours, mensuelle sinon. */
    public function evolution(array $per): array
    {
        [$r, $p] = $this->range('i.created_at', $per, 'a');
        $first = $this->db->query('SELECT MIN(created_at) FROM inscriptions_formations')->fetchColumn();
        $from = $per['from'] ? strtotime($per['from']) : ($first ? strtotime(date('Y-m-01', strtotime($first))) : null);
        if ($from === null) {
            return ['granularite' => 'mois', 'labels' => [], 'total' => [], 'confirmees' => []];
        }
        $to = $per['to'] ? min(strtotime($per['to']), time()) : time();
        $daily = ($to - $from) / 86400 <= 62;
        $fmt = $daily ? '%Y-%m-%d' : '%Y-%m';
        $data = [];
        foreach ($this->rows("SELECT DATE_FORMAT(i.created_at, '$fmt') AS k, COUNT(*) AS n, SUM(i.statut='confirmee') AS c FROM inscriptions_formations i WHERE 1=1 $r GROUP BY k", $p) as $row) {
            $data[$row['k']] = [(int) $row['n'], (int) $row['c']];
        }
        $labels = []; $tot = []; $conf = [];
        $cur = $daily ? strtotime(date('Y-m-d', $from)) : strtotime(date('Y-m-01', $from));
        $guard = 0;
        while ($cur <= $to && $guard++ < 400) {
            $k = date($daily ? 'Y-m-d' : 'Y-m', $cur);
            $labels[] = $daily ? date('j', $cur) . ' ' . fr_months()[(int) date('n', $cur) - 1] : fr_months()[(int) date('n', $cur) - 1] . ' ' . date('y', $cur);
            $tot[] = $data[$k][0] ?? 0;
            $conf[] = $data[$k][1] ?? 0;
            $cur = strtotime($daily ? '+1 day' : '+1 month', $cur);
        }
        return ['granularite' => $daily ? 'jour' : 'mois', 'labels' => $labels, 'total' => $tot, 'confirmees' => $conf];
    }

    public function popularite(array $per, int $limit = 8): array
    {
        [$r, $p] = $this->range('i.created_at', $per, 'a');
        $rows = $this->rows(
            "SELECT f.titre, COUNT(*) AS n FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id
             WHERE i.statut <> 'annulee' $r GROUP BY f.id, f.titre ORDER BY n DESC, f.titre LIMIT " . (int) $limit, $p
        );
        return ['labels' => array_column($rows, 'titre'), 'values' => array_map('intval', array_column($rows, 'n'))];
    }

    public function geographie(array $per, int $limit = 10): array
    {
        [$r, $p] = $this->range('i.created_at', $per, 'a');
        $rows = $this->rows(
            "SELECT COALESCE(NULLIF(u.gouvernorat,''), 'Non renseigné') AS g, COUNT(*) AS n FROM inscriptions_formations i JOIN users u ON u.id = i.user_id
             WHERE i.statut <> 'annulee' $r GROUP BY g ORDER BY n DESC, g LIMIT " . (int) $limit, $p
        );
        return ['labels' => array_column($rows, 'g'), 'values' => array_map('intval', array_column($rows, 'n'))];
    }

    public function statuts(array $per): array
    {
        $k = $this->kpis($per);
        return ['labels' => ['En attente', 'Confirmées', 'Refusées', 'Annulées'], 'values' => [$k['attente'], $k['confirmees'], $k['refusees'], $k['annulees']]];
    }

    public function remplissage(array $per, int $limit = 10): array
    {
        [$r, $p] = $this->range('f.date_debut', $per, 'b');
        $rows = $this->rows(
            "SELECT f.titre, f.capacite_max AS cap,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id=f.id AND x.statut='confirmee') AS conf,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id=f.id AND x.statut='en_attente') AS att
             FROM formations f WHERE f.statut_publication='publiee' AND f.archived_at IS NULL $r
             ORDER BY (f.date_fin >= NOW()) DESC, f.date_debut ASC LIMIT " . (int) $limit, $p
        );
        $o = ['labels' => [], 'confirmees' => [], 'attente' => [], 'libres' => [], 'capacites' => []];
        foreach ($rows as $x) {
            $o['labels'][] = $x['titre'];
            $o['confirmees'][] = (int) $x['conf'];
            $o['attente'][] = (int) $x['att'];
            $o['libres'][] = max(0, (int) $x['cap'] - (int) $x['conf'] - (int) $x['att']);
            $o['capacites'][] = (int) $x['cap'];
        }
        return $o;
    }

    public function domaines(array $per): array
    {
        [$r, $p] = $this->range('i.created_at', $per, 'a');
        $rows = $this->rows(
            "SELECT f.categorie AS c, COUNT(*) AS n FROM inscriptions_formations i JOIN formations f ON f.id = i.formation_id
             WHERE i.statut <> 'annulee' $r GROUP BY f.categorie ORDER BY n DESC", $p
        );
        return ['keys' => array_column($rows, 'c'), 'labels' => array_map(fn($x) => fm_cat_label($x['c']), $rows), 'values' => array_map('intval', array_column($rows, 'n'))];
    }

    /** Détail par formation (page « Statistiques & rapports » et export). */
    public function parFormation(array $per): array
    {
        [$r, $p] = $this->range('f.date_debut', $per, 'b');
        return $this->rows(
            "SELECT f.id, f.titre, f.categorie, f.niveau, f.date_debut, f.date_fin, f.lieu, f.capacite_max, f.statut_publication,
                    COUNT(i.id) AS total, COALESCE(SUM(i.statut='en_attente'),0) AS attente, COALESCE(SUM(i.statut='confirmee'),0) AS confirmees,
                    COALESCE(SUM(i.statut='refusee'),0) AS refusees, COALESCE(SUM(i.statut='annulee'),0) AS annulees
             FROM formations f LEFT JOIN inscriptions_formations i ON i.formation_id = f.id
             WHERE f.archived_at IS NULL $r GROUP BY f.id ORDER BY f.date_debut DESC", $p
        );
    }

    public function parMois(array $per): array
    {
        [$r, $p] = $this->range('i.created_at', $per, 'a');
        return $this->rows(
            "SELECT DATE_FORMAT(i.created_at,'%Y-%m') AS mois, COUNT(*) AS total, SUM(i.statut='confirmee') AS confirmees,
                    SUM(i.statut='refusee') AS refusees, SUM(i.statut='en_attente') AS attente, SUM(i.statut='annulee') AS annulees
             FROM inscriptions_formations i WHERE 1=1 $r GROUP BY mois ORDER BY mois", $p
        );
    }

    /** Analyse & Performance : constats et recommandations 100 % calculés depuis les chiffres réels. */
    public function insights(array $per, array $k): array
    {
        $out = [];
        $nb = $k['inscriptions'];
        if ($nb === 0) {
            $out[] = ['tone' => 'info', 'icon' => 'sparkle', 'titre' => 'Pas encore assez de données', 'texte' => 'Aucune inscription sur cette période. Les analyses et recommandations apparaîtront dès les premières demandes ; en attendant, publiez et promouvez vos prochaines formations.'];
        }

        // 1 + 2. Formation la plus populaire / meilleur remplissage
        [$r, $p] = $this->range('f.date_debut', $per, 'b');
        $rows = $this->rows(
            "SELECT f.titre, f.capacite_max AS cap, f.date_debut, f.date_fin,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id=f.id AND x.statut IN ('en_attente','confirmee')) AS occ,
                    (SELECT COUNT(*) FROM inscriptions_formations x WHERE x.formation_id=f.id AND x.statut <> 'annulee') AS dem
             FROM formations f WHERE f.statut_publication='publiee' AND f.archived_at IS NULL $r", $p
        );
        if ($rows) {
            $pop = $rows; usort($pop, fn($a, $b) => $b['dem'] <=> $a['dem']);
            if ($pop[0]['dem'] > 0) {
                $out[] = ['tone' => 'ok', 'icon' => 'star', 'titre' => 'Formation la plus populaire', 'texte' => '« ' . $pop[0]['titre'] . ' » attire le plus d\'agriculteurs : ' . $pop[0]['dem'] . ' demande' . ($pop[0]['dem'] > 1 ? 's' : '') . ' d\'inscription.'];
            }
            $fill = $rows; usort($fill, fn($a, $b) => ($b['occ'] / $b['cap']) <=> ($a['occ'] / $a['cap']));
            if ($fill[0]['occ'] > 0) {
                $pct = (int) round(min(100, $fill[0]['occ'] / $fill[0]['cap'] * 100));
                $out[] = ['tone' => 'ok', 'icon' => 'award', 'titre' => 'Meilleur taux de remplissage', 'texte' => '« ' . $fill[0]['titre'] . ' » est remplie à ' . $pct . ' % (' . $fill[0]['occ'] . ' place' . ($fill[0]['occ'] > 1 ? 's' : '') . ' sur ' . $fill[0]['cap'] . ').'];
            }
            $full = array_filter($rows, fn($x) => $x['occ'] >= $x['cap'] && strtotime($x['date_fin']) >= time());
            if ($full) {
                $out[] = ['tone' => 'warn', 'icon' => 'plus', 'titre' => 'Formations complètes', 'texte' => count($full) . ' formation' . (count($full) > 1 ? 's sont complètes' : ' est complète') . ' (« ' . reset($full)['titre'] . ' »' . (count($full) > 1 ? ' notamment' : '') . '). La demande dépasse l\'offre : ouvrez une nouvelle session ou augmentez la capacité.'];
            }
            $low = array_filter($rows, fn($x) => strtotime($x['date_debut']) > time() && strtotime($x['date_debut']) < time() + 45 * 86400 && $x['occ'] / $x['cap'] < 0.25);
            if ($low) {
                usort($low, fn($a, $b) => strtotime($a['date_debut']) <=> strtotime($b['date_debut']));
                $names = array_map(fn($x) => '« ' . $x['titre'] . ' » (' . $x['occ'] . '/' . $x['cap'] . ')', array_slice($low, 0, 3));
                $out[] = ['tone' => 'warn', 'icon' => 'alert', 'titre' => 'Formations avec peu d\'inscriptions', 'texte' => 'Début dans moins de 45 jours et moins de 25 % de remplissage : ' . implode(', ', $names) . '. Pensez à les promouvoir (SMS, annonce, accueil du site) ou à reconsidérer la date.'];
            }
        }

        // 3. Domaines
        $dom = $this->domaines($per);
        if ($dom['values']) {
            $tot = array_sum($dom['values']);
            $top = [];
            foreach (array_slice(array_keys($dom['values']), 0, 2) as $i) {
                $top[] = '« ' . $dom['labels'][$i] . ' » (' . $dom['values'][$i] . ' · ' . (int) round($dom['values'][$i] / $tot * 100) . ' %)';
            }
            $reco = $dom['keys'][0] === 'irrigation'
                ? 'Les formations consacrées à l\'irrigation attirent particulièrement les agriculteurs. Pensez à proposer de nouvelles sessions dans ce domaine.'
                : 'Pensez à proposer de nouvelles sessions, ou une formation de niveau supérieur, dans le domaine « ' . $dom['labels'][0] . ' ».';
            $out[] = ['tone' => 'info', 'icon' => 'target', 'titre' => 'Domaines les plus recherchés', 'texte' => 'Le plus demandé : ' . implode(' puis ', $top) . '. ' . $reco . ($tot < 5 ? ' (Échantillon encore réduit : ' . $tot . ' demandes.)' : '')];
        }

        // 4. Gouvernorats
        $geo = $this->geographie($per, 3);
        if ($geo['values']) {
            $parts = [];
            foreach ($geo['labels'] as $i => $g) { $parts[] = $g . ' (' . $geo['values'][$i] . ')'; }
            $out[] = ['tone' => 'info', 'icon' => 'pin', 'titre' => 'Gouvernorats les plus représentés', 'texte' => 'Les inscrits viennent surtout de : ' . implode(', ', $parts) . '. Envisagez des sessions délocalisées dans les gouvernorats peu représentés pour élargir l\'audience.'];
        }

        // 6. Périodes de forte demande
        $mois = $this->parMois($per);
        if (count($mois) >= 2) {
            usort($mois, fn($a, $b) => $b['total'] <=> $a['total']);
            $m = $mois[0]; $t = strtotime($m['mois'] . '-01');
            $out[] = ['tone' => 'info', 'icon' => 'calendar', 'titre' => 'Période de forte demande', 'texte' => 'Le pic d\'inscriptions a eu lieu en ' . fr_months()[(int) date('n', $t) - 1] . ' ' . date('Y', $t) . ' (' . $m['total'] . ' demande' . ($m['total'] > 1 ? 's' : '') . '). Programmez les annonces de vos prochaines formations avant cette période.'];
        }

        // 7. File d'attente et incidents d'envoi (tous temps : ce sont des actions à mener maintenant)
        $late = (int) $this->db->query("SELECT COUNT(*) FROM inscriptions_formations WHERE statut='en_attente' AND created_at < (NOW() - INTERVAL 2 DAY)")->fetchColumn();
        if ($late > 0) {
            $out[] = ['tone' => 'warn', 'icon' => 'clock', 'titre' => 'Demandes à traiter', 'texte' => $late . ' demande' . ($late > 1 ? 's attendent' : ' attend') . ' une décision depuis plus de 48 h. Les agriculteurs sont en attente de votre réponse.', 'lien' => ['admin_inscriptions', ['statut' => 'en_attente'], 'Traiter les demandes']];
        }
        $fail = (int) $this->db->query("SELECT COUNT(*) FROM notifications_formations WHERE statut='echoue'")->fetchColumn();
        if ($fail > 0) {
            $out[] = ['tone' => 'danger', 'icon' => 'mail', 'titre' => 'Notifications en échec', 'texte' => $fail . ' notification' . ($fail > 1 ? 's n\'ont' : ' n\'a') . ' pas pu être envoyée' . ($fail > 1 ? 's' : '') . '. Vérifiez la configuration SMTP / SMS puis relancez les envois.', 'lien' => ['admin_formations_notifs', ['statut' => 'echoue'], 'Voir et relancer']];
        }
        return $out;
    }
}
