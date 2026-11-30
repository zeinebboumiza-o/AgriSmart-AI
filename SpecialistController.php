<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/SpecialisteModel.php';

class SpecialistController extends BaseController
{
    public const SPECIALITES = [
        'Irrigation et eau', 'Maladies des plantes', 'Arboriculture', 'Céréaliculture',
        'Maraîchage', 'Fertilisation et sols', 'Agriculture durable',
    ];
    private const PER_PAGE = 9;

    // ---------------------------------------------------------------- PROFIL PRO
    public function profile(): void
    {
        $uid = self::currentUserId();
        $st = $this->db->prepare('SELECT * FROM specialiste_profils WHERE user_id = :u');
        $st->execute(['u' => $uid]);
        $row = $st->fetch() ?: [];
        $old = [
            'specialite' => (string) ($row['specialite'] ?? ''), 'annees_experience' => (string) ($row['annees_experience'] ?? '0'),
            'zone_gouvernorat' => (string) ($row['zone_gouvernorat'] ?? ''), 'bio' => (string) ($row['bio'] ?? ''),
            'disponible' => (string) ($row['disponible'] ?? '1'),
        ];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $t = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            $old = [
                'specialite' => $t('specialite'), 'annees_experience' => $t('annees_experience'),
                'zone_gouvernorat' => $t('zone_gouvernorat'), 'bio' => $t('bio'),
                'disponible' => isset($_POST['disponible']) ? '1' : '0',
            ];
            $errors = $this->csrfOk($_POST) ? $this->validate($old) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO specialiste_profils (user_id, specialite, annees_experience, zone_gouvernorat, bio, disponible)
                     VALUES (:u,:s,:a,:z,:b,:d)
                     ON DUPLICATE KEY UPDATE specialite=VALUES(specialite), annees_experience=VALUES(annees_experience),
                       zone_gouvernorat=VALUES(zone_gouvernorat), bio=VALUES(bio), disponible=VALUES(disponible)'
                )->execute([
                    'u' => $uid, 's' => $old['specialite'], 'a' => (int) $old['annees_experience'],
                    'z' => $old['zone_gouvernorat'] !== '' ? $old['zone_gouvernorat'] : null,
                    'b' => $old['bio'] !== '' ? $old['bio'] : null, 'd' => (int) $old['disponible'],
                ]);
                $this->audit('specialist_profile_update', $old['specialite']);
                flash('success', 'Votre profil professionnel a été enregistré.');
                redirect('specialist_profile');
            }
        }
        $this->render('specialists/profile', [
            'title' => 'Mon profil professionnel', 'space' => 'specialist', 'old' => $old, 'errors' => $errors,
            'specialites' => self::SPECIALITES, 'govs' => tn_governorates(), 'exists' => (bool) $row,
        ], 'app');
    }

    private function validate(array $d): array
    {
        $e = [];
        if (!in_array($d['specialite'], self::SPECIALITES, true)) { $e[] = 'Veuillez choisir une spécialité dans la liste.'; }
        if (!ctype_digit($d['annees_experience']) || (int) $d['annees_experience'] > 60) { $e[] = 'Années d\'expérience : un nombre entre 0 et 60.'; }
        if ($d['zone_gouvernorat'] !== '' && !in_array($d['zone_gouvernorat'], tn_governorates(), true)) { $e[] = 'Zone d\'intervention invalide.'; }
        if (str_len($d['bio']) > 600) { $e[] = 'Présentation : 600 caractères maximum.'; }
        return $e;
    }

    // ---------------------------------------------------------------- ANNUAIRE (agriculteur)
    public function directory(): void
    {
        $s = fn($k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $f = [
            'q' => substr($s('q'), 0, 100),
            'specialite' => in_array($s('specialite'), self::SPECIALITES, true) ? $s('specialite') : '',
            'zone' => in_array($s('zone'), tn_governorates(), true) ? $s('zone') : '',
            'dispo' => $s('dispo') === '1' ? '1' : '',
        ];
        $c = ["u.role = 'specialiste'", "u.statut = 'actif'"];
        $p = [];
        if ($f['q'] !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
            $c[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.username LIKE :q3 OR sp.bio LIKE :q4)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if ($f['specialite'] !== '') { $c[] = 'sp.specialite = :sp'; $p['sp'] = $f['specialite']; }
        if ($f['zone'] !== '') { $c[] = 'sp.zone_gouvernorat = :z'; $p['z'] = $f['zone']; }
        if ($f['dispo'] === '1') { $c[] = 'sp.disponible = 1'; }
        $from = 'FROM users u JOIN specialiste_profils sp ON sp.user_id = u.id WHERE ' . implode(' AND ', $c);

        $st = $this->db->prepare("SELECT COUNT(*) $from");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

        $st = $this->db->prepare(
            "SELECT u.id AS user_id, u.username, u.nom, u.prenom, u.email, u.telephone, sp.specialite, sp.annees_experience, sp.zone_gouvernorat, sp.bio, sp.disponible
             $from ORDER BY sp.disponible DESC, sp.annees_experience DESC, u.id ASC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $st->execute($p);
        $items = array_map(fn(array $r) => SpecialisteModel::fromArray($r), $st->fetchAll());

        $this->render('specialists/directory', [
            'title' => 'Trouver un spécialiste', 'space' => 'farmer', 'items' => $items, 'total' => $total,
            'page' => $page, 'pages' => $pages, 'filters' => $f, 'query' => array_filter($f),
            'specialites' => self::SPECIALITES, 'govs' => tn_governorates(),
        ], 'app');
    }
}
