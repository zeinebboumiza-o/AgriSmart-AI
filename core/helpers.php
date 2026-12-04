<?php
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/');
}

function url(string $action, array $params = []): string
{
    return base_url() . '/index.php?' . http_build_query(['action' => $action] + $params);
}

function asset(string $path): string
{
    return base_url() . '/public/assets/' . ltrim($path, '/');
}

function redirect(string $action, array $params = []): void
{
    header('Location: ' . url($action, $params));
    exit;
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null) {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
        return null;
    }
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

function role_label(string $role): string
{
    return ['admin' => 'Administrateur', 'specialiste' => 'Expert agricole', 'agriculteur' => 'Agriculteur'][$role] ?? $role;
}

function space_for_role(string $role): string
{
    return ['admin' => 'admin', 'specialiste' => 'specialist'][$role] ?? 'farmer';
}

function home_action_for_role(string $role): string
{
    return ['admin' => 'admin', 'specialiste' => 'specialist'][$role] ?? 'dashboard';
}

function route_exists(string $action): bool
{
    static $routes = null;
    $routes ??= require __DIR__ . '/../routes/routes.php';
    return isset($routes[$action]);
}

function tn_governorates(): array
{
    return ['Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan','Kasserine','Kébili','Le Kef',
            'Mahdia','La Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid','Siliana','Sousse','Tataouine',
            'Tozeur','Tunis','Zaghouan'];
}

function svg_bars(array $data, string $color = '#2E7D32', int $h = 180): string
{
    $n = max(count($data), 1);
    $w = 420;
    $max = max(array_merge([1], array_values($data)));
    $bw = (int) floor(($w - 20) / $n) - 12;
    $out = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . ($h + 30) . '" role="img" aria-label="Graphique à barres">';
    $i = 0;
    foreach ($data as $label => $val) {
        $x = 10 + $i * ($bw + 12);
        $bh = (int) round(($val / $max) * ($h - 24));
        $out .= '<rect x="' . $x . '" y="' . ($h - $bh) . '" width="' . $bw . '" height="' . $bh . '" rx="6" fill="' . e($color) . '"><title>' . e($label) . ' : ' . e($val) . '</title></rect>';
        $out .= '<text x="' . ($x + $bw / 2) . '" y="' . ($h - $bh - 6) . '" text-anchor="middle" class="chart-val">' . e($val) . '</text>';
        $out .= '<text x="' . ($x + $bw / 2) . '" y="' . ($h + 18) . '" text-anchor="middle" class="chart-lbl">' . e($label) . '</text>';
        $i++;
    }
    return $out . '</svg>';
}

function list_url(string $action, array $current, array $override = []): string
{
    $params = array_filter(array_merge($current, $override), fn($v) => $v !== '' && $v !== null);
    return url($action, $params);
}

function statut_label(string $statut): string
{
    return ['actif' => 'Actif', 'suspendu' => 'Désactivé'][$statut] ?? $statut;
}

function lang_label(string $l): string
{
    return ['fr' => 'Français', 'ar' => 'العربية'][$l] ?? $l;
}

function str_len(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

function initial(string $s): string
{
    return preg_match('/^./us', $s, $m) ? strtoupper($m[0]) : '?';
}

function num_fr($v, int $dec = 0): string
{
    return number_format((float) $v, $dec, ',', ' ');
}

function fr_months(): array
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
}

function fr_date_long(?int $ts = null): string
{
    $ts ??= time();
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'][(int) date('w', $ts)];
    $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) date('n', $ts) - 1];
    return $j . ' ' . date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts);
}

function time_ago(?string $dt): string
{
    if (!$dt) { return ''; }
    $d = time() - strtotime($dt);
    if ($d < 60) { return 'à l\'instant'; }
    if ($d < 3600) { return 'il y a ' . intdiv($d, 60) . ' min'; }
    if ($d < 86400) { return 'il y a ' . intdiv($d, 3600) . ' h'; }
    if ($d < 86400 * 30) { return 'il y a ' . intdiv($d, 86400) . ' j'; }
    return 'le ' . date('d/m/Y', strtotime($dt));
}

function last_months(int $n = 6): array
{
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $ts = strtotime(date('Y-m-01') . " -$i month");
        $out[date('Y-m', $ts)] = fr_months()[(int) date('n', $ts) - 1];
    }
    return $out;
}

function greeting(): string
{
    $h = (int) date('G');
    return $h < 5 ? 'Bonsoir' : ($h < 18 ? 'Bonjour' : 'Bonsoir');
}

function consultation_statut_label(string $s): string
{
    return ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'repondue' => 'Répondue', 'cloturee' => 'Clôturée'][$s] ?? $s;
}

function consultation_statut_badge(string $s): string
{
    return ['en_attente' => 'warn', 'en_cours' => 'info', 'repondue' => 'ok', 'cloturee' => 'mute'][$s] ?? 'mute';
}

function consultation_categories(): array
{
    return ['irrigation' => 'Irrigation & eau', 'maladie' => 'Maladie / ravageur', 'sol' => 'Sol & fertilisation', 'culture' => 'Conduite de culture', 'autre' => 'Autre question'];
}

function notif_type_icon(string $t): string
{
    return ['irrigation' => 'drop', 'meteo' => 'sun', 'diagnostic' => 'scan', 'finance' => 'coin', 'systeme' => 'bell'][$t] ?? 'bell';
}

function nice_max(float $v): float
{
    if ($v <= 0) { return 4; }
    $p = 10 ** floor(log10($v));
    foreach ([1, 2, 2.5, 5, 10] as $m) {
        if ($v <= $m * $p) { return $m * $p; }
    }
    return 10 * $p;
}

function chart_line(array $labels, array $series, int $h = 230): string
{
    $w = 560; $pl = 40; $pr = 14; $pt = 14; $pb = 32;
    $n = max(count($labels), 2);
    $all = [0];
    foreach ($series as $s) { $all = array_merge($all, array_map('floatval', $s['values'])); }
    $max = nice_max(max($all));
    $x = fn(int $i) => $pl + ($w - $pl - $pr) * ($n === 1 ? 0.5 : $i / ($n - 1));
    $y = fn(float $v) => $pt + ($h - $pt - $pb) * (1 - $v / $max);
    $id = 'g' . substr(md5(json_encode($series) . microtime()), 0, 6);
    $o = '<svg class="chart chart-lines" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Graphique en courbes">';
    $o .= '<defs>';
    foreach ($series as $k => $s) {
        $o .= '<linearGradient id="' . $id . $k . '" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="' . e($s['color']) . '" stop-opacity=".22"/><stop offset="1" stop-color="' . e($s['color']) . '" stop-opacity="0"/></linearGradient>';
    }
    $o .= '</defs>';
    for ($g = 0; $g <= 4; $g++) {
        $gy = $pt + ($h - $pt - $pb) * $g / 4;
        $val = $max * (1 - $g / 4);
        $o .= '<line class="grid" x1="' . $pl . '" x2="' . ($w - $pr) . '" y1="' . $gy . '" y2="' . $gy . '"/>';
        $o .= '<text class="axis" x="' . ($pl - 8) . '" y="' . ($gy + 4) . '" text-anchor="end">' . e(num_fr($val, $val < 10 && floor($val) != $val ? 1 : 0)) . '</text>';
    }
    $i = 0;
    foreach ($labels as $l) {
        $o .= '<text class="axis" x="' . $x($i) . '" y="' . ($h - 8) . '" text-anchor="middle">' . e($l) . '</text>';
        $i++;
    }
    foreach ($series as $k => $s) {
        $pts = [];
        foreach (array_values($s['values']) as $j => $v) { $pts[] = [$x($j), $y((float) $v)]; }
        if (!$pts) { continue; }
        $d = 'M' . implode(' L', array_map(fn($p) => round($p[0], 1) . ' ' . round($p[1], 1), $pts));
        $area = $d . ' L' . round(end($pts)[0], 1) . ' ' . ($h - $pb) . ' L' . round($pts[0][0], 1) . ' ' . ($h - $pb) . ' Z';
        $o .= '<path class="chart-area" d="' . $area . '" fill="url(#' . $id . $k . ')"/>';
        $o .= '<path class="chart-line" pathLength="1" d="' . $d . '" stroke="' . e($s['color']) . '"/>';
        foreach (array_values($s['values']) as $j => $v) {
            $o .= '<circle class="chart-dot" cx="' . round($pts[$j][0], 1) . '" cy="' . round($pts[$j][1], 1) . '" r="4.5" fill="#fff" stroke="' . e($s['color']) . '" data-tip="' . e($s['name'] . ' · ' . (array_values($labels)[$j] ?? '') . ' : ' . num_fr($v, floor((float) $v) == (float) $v ? 0 : 1)) . '"/>';
        }
    }
    return $o . '</svg>';
}

function chart_legend(array $series): string
{
    $o = '<ul class="legend">';
    foreach ($series as $s) { $o .= '<li><i style="background:' . e($s['color']) . '"></i>' . e($s['name']) . '</li>'; }
    return $o . '</ul>';
}

function chart_donut(array $data, ?array $colors = null, string $center = ''): string
{
    $colors ??= ['#245a33', '#7cb342', '#e6a91f', '#3a9bd1', '#a5d07a', '#c98a4b', '#8fcbea'];
    $total = array_sum($data);
    $o = '<div class="donut-wrap"><svg class="chart chart-donut" viewBox="0 0 160 160" role="img" aria-label="Graphique en anneau">';
    $o .= '<circle cx="80" cy="80" r="58" fill="none" stroke="#eef2ea" stroke-width="20"/>';
    $off = 0; $i = 0;
    foreach ($data as $label => $v) {
        $pct = $total > 0 ? $v / $total * 100 : 0;
        $c = $colors[$i % count($colors)];
        if ($pct > 0) {
            $o .= '<circle class="donut-seg" cx="80" cy="80" r="58" fill="none" stroke="' . e($c) . '" stroke-width="20" pathLength="100" stroke-dasharray="' . round($pct, 2) . ' ' . round(100 - $pct, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" style="--d:' . ($i * 0.12) . 's" transform="rotate(-90 80 80)" data-tip="' . e($label . ' : ' . num_fr($v) . ' (' . num_fr($pct) . ' %)') . '"/>';
        }
        $off += $pct; $i++;
    }
    $o .= '<text x="80" y="78" text-anchor="middle" class="donut-total">' . e(num_fr($total)) . '</text>';
    $o .= '<text x="80" y="97" text-anchor="middle" class="donut-label">' . e($center) . '</text></svg><ul class="legend legend-col">';
    $i = 0;
    foreach ($data as $label => $v) {
        $pct = $total > 0 ? $v / $total * 100 : 0;
        $o .= '<li><i style="background:' . e($colors[$i % count($colors)]) . '"></i><span>' . e($label) . '</span><b>' . e(num_fr($pct)) . ' %</b></li>';
        $i++;
    }
    return $o . '</ul></div>';
}

function chart_hbars(array $data, string $unit = '', string $tone = 'green'): string
{
    $max = max(array_merge([0.0001], array_map('floatval', array_values($data))));
    $o = '<ul class="hbars hbars-' . e($tone) . '">';
    $i = 0;
    foreach ($data as $label => $v) {
        $pct = round((float) $v / $max * 100, 1);
        $o .= '<li><div class="hb-top"><span>' . e($label) . '</span><b>' . e(num_fr($v, floor((float) $v) == (float) $v ? 0 : 2)) . ($unit !== '' ? ' ' . e($unit) : '') . '</b></div><div class="hb-track"><i style="--w:' . $pct . '%;--d:' . ($i * 0.08) . 's"></i></div></li>';
        $i++;
    }
    return $o . '</ul>';
}

function illustration(string $file, string $alt, int $w, int $h, string $class = ''): string
{
    $hd = preg_replace('/(\.\w+)$/', '@2x$1', $file);
    $srcset = is_file(__DIR__ . '/../public/assets/img/' . $hd) ? ' srcset="' . e(asset('img/' . $file)) . ' 1x, ' . e(asset('img/' . $hd)) . ' 2x"' : '';
    return '<img class="' . e($class) . '" src="' . e(asset('img/' . $file)) . '"' . $srcset . ' width="' . $w . '" height="' . $h . '" alt="' . e($alt) . '" decoding="async">';
}

function audit_label(string $a): array
{
    $m = [
        'login' => ['s\'est connecté', 'user'], 'logout' => ['s\'est déconnecté', 'logout'], 'login_failed' => ['échec de connexion', 'lock'],
        'login_role_mismatch' => ['profil de connexion incorrect', 'lock'], 'register' => ['nouvelle inscription agriculteur', 'sprout'],
        'register_expert' => ['inscription expert à valider', 'expert'], 'expert_approve' => ['compte expert validé', 'check-circle'],
        'user_create' => ['compte créé', 'plus'], 'user_update' => ['compte modifié', 'user'], 'user_delete' => ['compte supprimé', 'x'],
        'user_activate' => ['compte activé', 'check-circle'], 'user_deactivate' => ['compte désactivé', 'lock'],
        'exploitation_create' => ['exploitation ajoutée', 'farm'], 'exploitation_update' => ['exploitation modifiée', 'farm'], 'exploitation_delete' => ['exploitation supprimée', 'farm'],
        'consultation_create' => ['nouvelle demande d\'avis', 'chat'], 'consultation_reply' => ['réponse d\'expert envoyée', 'send'],
        'consultation_take' => ['demande prise en charge', 'inbox'], 'consultation_close' => ['demande clôturée', 'check'],
        'consultation_assign' => ['demande attribuée', 'expert'], 'notification_broadcast' => ['notification diffusée', 'bell'],
        'setting_update' => ['paramètre modifié', 'cog'], 'specialist_profile_update' => ['profil expert mis à jour', 'expert'],
        'password_reset_requested' => ['réinitialisation demandée', 'lock'], 'password_reset_done' => ['mot de passe réinitialisé', 'lock'],
        'agri_data_view' => ['consultation de données agricoles', 'eye'], 'consultation_view' => ['demande consultée', 'eye'],
    ];
    return $m[$a] ?? [str_replace('_', ' ', $a), 'sparkle'];
}

function lp_mark(): string
{
    return '<svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 29V15" stroke="#c8f25a" stroke-width="2.6" stroke-linecap="round"/>'
        . '<path d="M16 16C16 9.5 11.6 6 4.5 6c0 6.6 4.6 10 11.5 10Z" fill="#c8f25a"/>'
        . '<path d="M16 14.5C16 8.8 20 5.5 27 5.5c0 6-4.2 9-11 9Z" fill="#9ad63a"/></svg>';
}

function observation_statut_label(string $s): string
{
    return ['ouverte' => 'Ouverte', 'conseillee' => 'Conseillée', 'resolue' => 'Résolue'][$s] ?? $s;
}

function observation_statut_badge(string $s): string
{
    return ['ouverte' => 'warn', 'conseillee' => 'info', 'resolue' => 'ok'][$s] ?? 'mute';
}

function symptomes_labels(?string $codes): array
{
    $liste = class_exists('Observation') ? Observation::SYMPTOMES : [];
    $out = [];
    foreach (array_filter(explode(',', (string) $codes)) as $c) {
        $out[] = $liste[$c] ?? $c;
    }
    return $out;
}

function conseil_type_label(string $t): string
{
    return class_exists('Conseil') ? (Conseil::TYPES[$t] ?? $t) : $t;
}

function efficacite_badge(?string $e): string
{
    return ['efficace' => 'ok', 'partiel' => 'warn', 'inefficace' => 'danger'][$e] ?? 'mute';
}

function full_name(?string $prenom, ?string $nom, ?string $username = ''): string
{
    $n = trim(($prenom ?? '') . ' ' . ($nom ?? ''));
    return $n !== '' ? $n : (string) $username;
}
