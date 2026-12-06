<?php
/**
 * Fonctions utilitaires du module « Formations agricoles ».
 * Chargé à la demande par FormationC / FormationAdminC / HomeC (aucune modification du noyau).
 */

function fm_categories(): array
{
    return [
        'irrigation'    => ['Irrigation & économie d\'eau', 'drop'],
        'maladies'      => ['Maladies & protection des cultures', 'scan'],
        'sol'           => ['Sol & fertilité', 'field'],
        'oliviers'      => ['Oliveraie', 'leaf'],
        'maraichage'    => ['Maraîchage & serres', 'sprout'],
        'technologies'  => ['Agriculture & numérique', 'chip'],
        'rendement'     => ['Rendement & rentabilité', 'chart'],
        'fertilisation' => ['Fertilisation', 'flask'],
        'climat'        => ['Adaptation au climat', 'sun'],
        'durable'       => ['Agriculture durable', 'sprout'],
    ];
}

function fm_cat_label(string $c): string { return fm_categories()[$c][0] ?? ucfirst($c); }
function fm_cat_icon(string $c): string { return fm_categories()[$c][1] ?? 'leaf'; }

function fm_levels(): array
{
    return ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
}

function fm_level_label(string $l): string { return fm_levels()[$l] ?? $l; }

function fm_insc_statuts(): array
{
    return ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'refusee' => 'Refusée', 'annulee' => 'Annulée'];
}

function fm_insc_label(string $s): string { return fm_insc_statuts()[$s] ?? $s; }

function fm_insc_badge(string $s): string
{
    return ['en_attente' => 'warn', 'confirmee' => 'ok', 'refusee' => 'danger', 'annulee' => 'mute'][$s] ?? 'mute';
}

function fm_events(): array
{
    return ['demande_recue' => 'Demande reçue', 'confirmation' => 'Confirmation', 'refus' => 'Refus', 'annulation' => 'Annulation'];
}

function fm_ts($dt): int { return is_int($dt) ? $dt : (int) strtotime((string) $dt); }

function fm_date($dt): string
{
    $t = fm_ts($dt);
    return date('j', $t) . ' ' . fr_months()[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function fm_date_long($dt): string { return fr_date_long(fm_ts($dt)); }

function fm_time($dt): string { return date('H\hi', fm_ts($dt)) === '00h00' ? '' : str_replace('h00', 'h', date('H\hi', fm_ts($dt))); }

function fm_range($d1, $d2): string
{
    $a = fm_ts($d1); $b = fm_ts($d2);
    if (date('Y-m-d', $a) === date('Y-m-d', $b)) {
        return fm_date($a) . ' · ' . fm_time($a) . ' – ' . fm_time($b);
    }
    return 'Du ' . fm_date($a) . ' au ' . fm_date($b);
}

function fm_duree(array $f): string
{
    $days = (int) floor((strtotime(date('Y-m-d', fm_ts($f['date_fin']))) - strtotime(date('Y-m-d', fm_ts($f['date_debut'])))) / 86400) + 1;
    $h = (int) $f['duree_heures'];
    return $days > 1 ? $days . ' jours · ' . $h . ' h' : $h . ' h';
}

/** Lignes d'un champ texte multi-lignes (objectifs, programme) -> tableau nettoyé. */
function fm_lines(?string $t): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $t)), fn($l) => $l !== ''));
}

function fm_reserved(array $f): int { return (int) ($f['reserved'] ?? 0); }

function fm_places_left(array $f): int { return max(0, (int) $f['capacite_max'] - fm_reserved($f)); }

/**
 * État public d'une formation : [code, libellé, classe de badge, inscriptions possibles ?]
 * $f doit contenir `reserved` (places occupées : demandes en attente + confirmées).
 */
function fm_etat(array $f): array
{
    $now = time();
    if (!empty($f['archived_at'])) { return ['archivee', 'Archivée', 'mute', false]; }
    if (($f['statut_publication'] ?? '') === 'brouillon') { return ['brouillon', 'Brouillon', 'mute', false]; }
    if (fm_ts($f['date_fin']) < $now) { return ['terminee', 'Terminée', 'mute', false]; }
    if (fm_ts($f['date_debut']) <= $now) { return ['en_cours', 'En cours', 'info', false]; }
    if (!empty($f['ouverture_inscriptions_le']) && fm_ts($f['ouverture_inscriptions_le']) > $now) { return ['bientot', 'Bientôt disponible', 'info', false]; }
    if (empty($f['inscriptions_ouvertes'])) { return ['fermee', 'Inscriptions closes', 'mute', false]; }
    if (fm_places_left($f) <= 0) { return ['complete', 'Complète', 'danger', false]; }
    return ['ouverte', 'Ouverte', 'ok', true];
}

/** Une inscription peut-elle être annulée par l'agriculteur ? */
function fm_can_cancel(array $insc, array $f): bool
{
    if (!in_array($insc['statut'], ['en_attente', 'confirmee'], true)) { return false; }
    $limit = fm_ts($f['date_debut']) - ((int) $f['annulation_limite_jours']) * 86400;
    return time() < $limit;
}

function fm_cancel_deadline(array $f): string
{
    return fm_date(fm_ts($f['date_debut']) - ((int) $f['annulation_limite_jours']) * 86400);
}

function fm_csv_cell($v): string
{
    $s = (string) $v;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        $s = "'" . $s;
    }
    return $s;
}

/** Couverture : image téléversée, sinon illustration vectorielle propre à la catégorie. */
function fm_cover(array $f, string $class = 'fm-cover-img'): string
{
    if (!empty($f['image'])) {
        return '<img class="' . e($class) . '" src="' . e(url('formation_cover', ['id' => (int) $f['id'], 'v' => substr(md5((string) $f['image']), 0, 6)])) . '" alt="" loading="lazy" decoding="async">';
    }
    return fm_cover_svg((string) $f['categorie'], (int) ($f['id'] ?? 0), $class);
}

function fm_cover_svg(string $cat, int $seed = 0, string $class = 'fm-cover-img'): string
{
    static $n = 0;
    $n++;
    $id = 'fmc' . $n;
    $pal = [
        'irrigation'    => ['#0e4a6e', '#3a9bd1', '#8fcbea'],
        'maladies'      => ['#2f4f22', '#7cb342', '#d6e8b9'],
        'sol'           => ['#5b3d22', '#b9814a', '#ecd7b4'],
        'oliviers'      => ['#1f4a2b', '#7a9a3a', '#dfe8b6'],
        'maraichage'    => ['#14532d', '#e0614a', '#fbd9cf'],
        'technologies'  => ['#0d3b22', '#3a9bd1', '#c8f25a'],
        'rendement'     => ['#7a5410', '#e6a91f', '#fcf1d6'],
        'fertilisation' => ['#14532d', '#9ad63a', '#eaf7c7'],
        'climat'        => ['#1f5d8a', '#f3c04f', '#fdeab0'],
        'durable'       => ['#14532d', '#7cb342', '#e7f2df'],
    ][$cat] ?? ['#14532d', '#7cb342', '#e7f2df'];
    [$c1, $c2, $c3] = $pal;
    $em = [
        'irrigation' => '<path d="M560 120c46 58 76 100 76 140a76 76 0 0 1-152 0c0-40 30-82 76-140Z" fill="#fff" opacity=".92"/><path d="M522 268a40 40 0 0 0 36 36" fill="none" stroke="' . $c2 . '" stroke-width="9" stroke-linecap="round"/><g stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".8"><path d="M420 330v26M450 350v26M480 330v26M620 340v26M650 322v26"/></g>',
        'maladies' => '<path d="M470 330C440 220 500 130 640 110c10 130-60 220-170 220Z" fill="#fff" opacity=".93"/><path d="M470 330c40-70 90-120 150-170" stroke="' . $c1 . '" stroke-width="7" fill="none" stroke-linecap="round"/><circle cx="560" cy="210" r="13" fill="' . $c2 . '"/><circle cx="520" cy="262" r="9" fill="' . $c1 . '" opacity=".7"/><circle cx="600" cy="170" r="8" fill="' . $c1 . '" opacity=".7"/>',
        'sol' => '<g opacity=".95"><path d="M400 250h280v34H400z" fill="#fff" opacity=".9"/><path d="M400 284h280v34H400z" fill="' . $c3 . '"/><path d="M400 318h280v34H400z" fill="' . $c2 . '"/></g><path d="M540 250V150" stroke="#fff" stroke-width="8" stroke-linecap="round"/><path d="M540 190c0-34 22-52 56-52 0 32-22 52-56 52ZM540 168c0-26-18-40-46-40 0 26 18 40 46 40Z" fill="#fff"/>',
        'oliviers' => '<path d="M540 360V230M540 270l-52-52M540 250l54-50" stroke="#fff" stroke-width="12" stroke-linecap="round" fill="none"/><g fill="#fff" opacity=".95"><ellipse cx="540" cy="168" rx="92" ry="64"/><ellipse cx="478" cy="200" rx="52" ry="40"/><ellipse cx="604" cy="196" rx="54" ry="42"/></g><g fill="' . $c1 . '"><ellipse cx="505" cy="170" rx="9" ry="13"/><ellipse cx="560" cy="150" rx="9" ry="13"/><ellipse cx="590" cy="198" rx="9" ry="13"/><ellipse cx="520" cy="214" rx="9" ry="13"/></g>',
        'maraichage' => '<g fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round"><path d="M430 360v-60M520 360v-90M610 360v-70"/></g><g fill="#fff" opacity=".95"><circle cx="430" cy="286" r="26"/><circle cx="520" cy="250" r="32"/><circle cx="610" cy="270" r="28"/></g><g fill="' . $c1 . '"><path d="M430 262c-6-12-2-20 8-24-2 12 0 18-8 24ZM520 224c-8-12-4-22 8-26-2 14 2 20-8 26ZM610 246c-6-12-2-20 8-24-2 12 0 18-8 24Z"/></g>',
        'technologies' => '<g fill="none" stroke="#fff" stroke-width="8" stroke-linecap="round"><path d="M470 250a100 100 0 0 1 140 0"/><path d="M495 280a64 64 0 0 1 90 0"/></g><circle cx="540" cy="312" r="14" fill="#fff"/><path d="M540 326v40" stroke="#fff" stroke-width="9" stroke-linecap="round"/><g fill="' . $c3 . '"><rect x="420" y="130" width="46" height="34" rx="8"/><rect x="616" y="150" width="62" height="34" rx="8"/></g>',
        'rendement' => '<g fill="#fff" opacity=".95"><rect x="430" y="290" width="48" height="70" rx="8"/><rect x="500" y="240" width="48" height="120" rx="8"/><rect x="570" y="190" width="48" height="170" rx="8"/><rect x="640" y="130" width="48" height="230" rx="8"/></g><path d="M440 250l80-56 72-14 60-50" fill="none" stroke="' . $c3 . '" stroke-width="7" stroke-linecap="round"/>',
        'fertilisation' => '<path d="M540 360V230" stroke="#fff" stroke-width="10" stroke-linecap="round"/><path d="M540 236c0-46 34-72 86-72 0 46-34 72-86 72ZM540 262c0-36-28-56-68-56 0 36 28 56 68 56Z" fill="#fff"/><g fill="' . $c3 . '"><circle cx="440" cy="330" r="9"/><circle cx="470" cy="352" r="7"/><circle cx="630" cy="335" r="9"/><circle cx="600" cy="356" r="7"/></g>',
        'climat' => '<circle cx="520" cy="190" r="58" fill="' . $c3 . '"/><g stroke="' . $c3 . '" stroke-width="7" stroke-linecap="round"><path d="M520 100v-22M520 302v22M430 190h-22M632 190h22M456 126l-16-16M584 254l16 16M584 126l16-16M456 254l-16 16"/></g><path d="M520 280a42 42 0 0 1 4-84 62 62 0 0 1 120 14 36 36 0 0 1-4 70Z" fill="#fff" opacity=".95"/>',
        'durable' => '<path d="M470 300c-30-60 0-130 80-150 20 80-10 150-80 150Z" fill="#fff" opacity=".95"/><path d="M620 300c30-60 0-130-80-150-20 80 10 150 80 150Z" fill="#fff" opacity=".75"/><path d="M545 360V210" stroke="' . $c1 . '" stroke-width="8" stroke-linecap="round"/>',
    ][$cat] ?? '';
    $sun = in_array($cat, ['climat'], true) ? '' : '<circle cx="660" cy="96" r="36" fill="' . $c3 . '" opacity=".55"/>';
    return '<svg class="' . e($class) . ' fm-art" viewBox="0 0 800 500" preserveAspectRatio="xMidYMid slice" role="img" aria-hidden="true" focusable="false">'
        . '<defs><linearGradient id="' . $id . 'a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient>'
        . '<linearGradient id="' . $id . 'b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".28"/></linearGradient></defs>'
        . '<rect width="800" height="500" fill="url(#' . $id . 'a)"/>' . $sun
        . '<path d="M0 360C120 300 220 310 340 350S600 380 800 320V500H0Z" fill="#000" opacity=".16"/>'
        . '<path d="M0 410C140 360 260 380 400 410S650 430 800 380V500H0Z" fill="#000" opacity=".2"/>'
        . '<g class="fm-art-rows" stroke="#fff" stroke-opacity=".14" stroke-width="3" fill="none"><path d="M40 470C200 430 360 440 520 470"/><path d="M200 490C360 450 560 450 760 480"/></g>'
        . $em . '<rect width="800" height="500" fill="url(#' . $id . 'b)"/></svg>';
}
