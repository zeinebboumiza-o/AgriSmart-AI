<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/formations_helpers.php';
require_once __DIR__ . '/MailGateway.php';
require_once __DIR__ . '/SmsGateway.php';

/**
 * Notifications SMS + e-mail liées aux inscriptions aux formations.
 *
 * - dispatch() crée UNE ligne par (inscription, cycle, événement, canal) grâce à la clé unique dedup_key,
 *   puis tente l'envoi : pas de doublon, même si la requête est rejouée.
 * - Chaque tentative (succès, échec, canal non configuré) est enregistrée avec son motif.
 * - retry() / retryFailed() relancent les notifications échouées sur la même ligne.
 * - Aucun envoi n'est jamais simulé : sans configuration, la notification est enregistrée « échouée »
 *   avec un motif explicite et pourra être renvoyée dès que le canal est configuré.
 * - Un échec d'envoi n'interrompt jamais l'action de l'utilisateur (inscription, validation…).
 */
class FormationNotifier
{
    private PDO $db;
    private array $cfg;
    private MailGateway $mail;
    private SmsGateway $sms;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
        $this->cfg = require __DIR__ . '/../config/notifications.php';
        $this->mail = new MailGateway($this->cfg['mail']);
        $this->sms = new SmsGateway($this->cfg['sms']);
    }

    public function channels(): array
    {
        return ['email' => $this->mail->isConfigured(), 'sms' => $this->sms->isConfigured()];
    }

    /** Crée et envoie les notifications e-mail + SMS d'un événement. @return array<string,string> statut par canal */
    public function dispatch(int $inscriptionId, string $event): array
    {
        $out = [];
        try {
            $ctx = $this->context($inscriptionId);
            if (!$ctx) {
                return [];
            }
            foreach (['email', 'sms'] as $canal) {
                $key = 'i' . $inscriptionId . 'c' . $ctx['cycle'] . '-' . $event . '-' . $canal;
                $ins = $this->db->prepare(
                    'INSERT IGNORE INTO notifications_formations (inscription_id, user_id, canal, evenement, modele, statut, dedup_key)
                     VALUES (:i, :u, :c, :e, :m, \'en_attente\', :k)'
                );
                $ins->execute(['i' => $inscriptionId, 'u' => $ctx['user_id'], 'c' => $canal, 'e' => $event, 'm' => 'formation_' . $event . '_' . $canal, 'k' => $key]);
                if ($ins->rowCount() === 0) {
                    $out[$canal] = 'doublon_ignore';
                    continue;
                }
                $out[$canal] = $this->attempt((int) $this->db->lastInsertId());
            }
        } catch (\Throwable $e) {
            $this->log('dispatch #' . $inscriptionId . ' ' . $event . ' : ' . $e->getMessage());
        }
        return $out;
    }

    /** Relance une notification échouée (ou jamais tentée). @return string statut final */
    public function retry(int $notifId): string
    {
        try {
            return $this->attempt($notifId);
        } catch (\Throwable $e) {
            $this->log('retry #' . $notifId . ' : ' . $e->getMessage());
            return 'echoue';
        }
    }

    /** @return array{envoye:int,echoue:int,ignore:int} */
    public function retryFailed(int $limit = 100): array
    {
        $max = (int) $this->cfg['max_attempts'];
        $st = $this->db->prepare("SELECT id FROM notifications_formations WHERE statut IN ('echoue','en_attente') AND tentatives < :m ORDER BY id LIMIT " . (int) $limit);
        $st->execute(['m' => $max]);
        $r = ['envoye' => 0, 'echoue' => 0, 'ignore' => 0];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $s = $this->retry((int) $id);
            $r[$s === 'envoye' ? 'envoye' : ($s === 'echoue' ? 'echoue' : 'ignore')]++;
        }
        return $r;
    }

    private function attempt(int $id): string
    {
        // « Verrou » applicatif : une seule requête peut prendre la tentative (évite un double envoi concurrent).
        $claim = $this->db->prepare(
            "UPDATE notifications_formations SET tentatives = tentatives + 1, derniere_tentative_le = NOW()
             WHERE id = :id AND statut IN ('en_attente','echoue') AND tentatives < :max
               AND (derniere_tentative_le IS NULL OR derniere_tentative_le < (NOW() - INTERVAL 3 SECOND))"
        );
        $claim->execute(['id' => $id, 'max' => (int) $this->cfg['max_attempts']]);
        if ($claim->rowCount() === 0) {
            $st = $this->db->prepare('SELECT statut FROM notifications_formations WHERE id = :id');
            $st->execute(['id' => $id]);
            return (string) ($st->fetchColumn() ?: 'ignore');
        }
        $row = $this->db->prepare('SELECT * FROM notifications_formations WHERE id = :id');
        $row->execute(['id' => $id]);
        $n = $row->fetch();
        $ctx = $this->context((int) $n['inscription_id']);
        if (!$ctx) {
            return $this->finish($id, false, null, 'Inscription introuvable.', null, null);
        }
        $msg = $this->messages($ctx, $n['evenement']);

        if ($n['canal'] === 'sms') {
            $to = SmsGateway::normalize($ctx['telephone'], (string) $this->cfg['sms']['country_code']);
            if ($to === null) {
                return $this->finish($id, false, null, 'Numéro de téléphone absent ou invalide (mobile tunisien attendu : 8 chiffres commençant par 2, 4, 5 ou 9).', null, $msg['sms']);
            }
            $r = $this->sms->send($to, $msg['sms']);
            return $this->finish($id, $r['ok'], $r['id'], $r['error'], null, $msg['sms']);
        }

        if (!filter_var($ctx['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->finish($id, false, null, 'Adresse e-mail invalide.', $msg['subject'], $msg['text']);
        }
        $html = $this->renderEmail($ctx, $n['evenement'], $msg);
        $logo = __DIR__ . '/../public/assets/img/logo-mail.png';
        $r = $this->mail->send($ctx['email'], full_name($ctx['prenom'], $ctx['nom'], $ctx['username']), $msg['subject'], $html, $msg['text'], $logo);
        return $this->finish($id, $r['ok'], $r['id'], $r['error'], $msg['subject'], $msg['text']);
    }

    private function finish(int $id, bool $ok, ?string $providerId, ?string $error, ?string $sujet, ?string $contenu): string
    {
        $this->db->prepare(
            'UPDATE notifications_formations SET statut = :s, fournisseur_id = :p, erreur = :e, sujet = COALESCE(:su, sujet), contenu = COALESCE(:c, contenu),
                    envoye_le = ' . ($ok ? 'NOW()' : 'envoye_le') . ' WHERE id = :id'
        )->execute(['s' => $ok ? 'envoye' : 'echoue', 'p' => $providerId, 'e' => $ok ? null : $error, 'su' => $sujet, 'c' => $contenu, 'id' => $id]);
        if (!$ok) {
            $this->log('notification #' . $id . ' échouée : ' . $error);
        }
        return $ok ? 'envoye' : 'echoue';
    }

    private function context(int $inscriptionId): ?array
    {
        $st = $this->db->prepare(
            'SELECT i.id, i.cycle, i.statut, i.motif_refus, i.user_id,
                    f.id AS formation_id, f.titre, f.date_debut, f.date_fin, f.duree_heures, f.lieu, f.conditions, f.annulation_limite_jours,
                    u.username, u.nom, u.prenom, u.email, u.telephone
             FROM inscriptions_formations i
             JOIN formations f ON f.id = i.formation_id
             JOIN users u ON u.id = i.user_id
             WHERE i.id = :id'
        );
        $st->execute(['id' => $inscriptionId]);
        return $st->fetch() ?: null;
    }

    private function appUrl(): string
    {
        $u = rtrim((string) $this->cfg['app_url'], '/');
        if ($u !== '') {
            return $u;
        }
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '' || !preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
            return '';
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . $host . base_url();
    }

    /** Textes SMS / e-mail d'un événement. */
    public function messages(array $c, string $event): array
    {
        $prenom = trim((string) $c['prenom']) !== '' ? trim((string) $c['prenom']) : (string) $c['username'];
        $titre = (string) $c['titre'];
        $date = fm_date($c['date_debut']) . (fm_time($c['date_debut']) !== '' ? ' à ' . fm_time($c['date_debut']) : '');
        $lieu = (string) $c['lieu'];
        $m = [
            'demande_recue' => [
                'sms' => "Bonjour $prenom, nous avons bien reçu votre demande d'inscription à la formation $titre organisée par AgriSmart AI. Votre demande est en attente de validation. Vous serez informé de la décision. Merci !",
                'subject' => "Demande d'inscription reçue : $titre",
                'heading' => 'Nous avons bien reçu votre demande',
                'intro' => "Merci pour votre intérêt. Votre demande d'inscription à la formation « $titre » est enregistrée. Elle est en attente de validation par notre équipe : vous serez informé de la décision par e-mail et par SMS.",
                'statut' => 'En attente de validation', 'tone' => 'warn',
            ],
            'confirmation' => [
                'sms' => "Félicitations $prenom ! Votre inscription à la formation $titre est confirmée. Date : $date. Lieu : $lieu. Nous vous souhaitons une excellente formation avec AgriSmart AI.",
                'subject' => "Inscription confirmée : $titre",
                'heading' => 'Votre inscription est confirmée',
                'intro' => "Félicitations $prenom ! Votre place à la formation « $titre » est réservée. Toute l'équipe AgriSmart AI vous souhaite une formation riche et utile pour votre exploitation.",
                'statut' => 'Inscription confirmée', 'tone' => 'ok',
            ],
            'refus' => [
                'sms' => "Bonjour $prenom, nous sommes au regret de vous informer que votre demande d'inscription à la formation $titre n'a pas pu être retenue. D'autres formations sont disponibles sur AgriSmart AI. Merci de votre intérêt.",
                'subject' => "Votre demande d'inscription : $titre",
                'heading' => "Votre demande n'a pas pu être retenue",
                'intro' => "Bonjour $prenom, nous sommes au regret de vous informer que votre demande d'inscription à la formation « $titre » n'a pas pu être retenue cette fois-ci. De nouvelles sessions et d'autres formations sont régulièrement proposées sur AgriSmart AI.",
                'statut' => 'Demande non retenue', 'tone' => 'danger',
            ],
            'annulation' => [
                'sms' => "Bonjour $prenom, votre inscription à la formation $titre a bien été annulée. Vous pouvez vous réinscrire tant que des places sont disponibles. AgriSmart AI.",
                'subject' => "Inscription annulée : $titre",
                'heading' => 'Votre inscription est annulée',
                'intro' => "Bonjour $prenom, votre inscription à la formation « $titre » a bien été annulée. Vous pouvez vous réinscrire tant que des places sont disponibles.",
                'statut' => 'Inscription annulée', 'tone' => 'mute',
            ],
        ][$event];
        $m['text'] = $m['heading'] . "\n\n" . $m['intro'] . "\n\nFormation : $titre\nDate : " . fm_range($c['date_debut'], $c['date_fin']) . "\nDurée : " . fm_duree($c) . "\nLieu : $lieu\nStatut : " . $m['statut']
            . ($event === 'refus' && $c['motif_refus'] ? "\nMotif : " . $c['motif_refus'] : '')
            . "\n\nAgriSmart AI : gestion agricole intelligente.";
        return $m;
    }

    private function renderEmail(array $c, string $event, array $m): string
    {
        $url = $this->appUrl();
        $d = [
            'prenom' => trim((string) $c['prenom']) !== '' ? $c['prenom'] : $c['username'], 'nom' => (string) $c['nom'],
            'titre' => $c['titre'], 'heading' => $m['heading'], 'intro' => $m['intro'], 'statut' => $m['statut'], 'tone' => $m['tone'],
            'date' => fm_range($c['date_debut'], $c['date_fin']), 'debut_heure' => fm_time($c['date_debut']), 'duree' => fm_duree($c), 'lieu' => $c['lieu'],
            'event' => $event, 'motif' => $event === 'refus' ? (string) $c['motif_refus'] : '',
            'conditions' => (string) $c['conditions'], 'annulation_jours' => (int) $c['annulation_limite_jours'],
            'cta_url' => $url !== '' ? $url . '/index.php?' . http_build_query(['action' => $event === 'refus' ? 'formations' : 'mes_formations']) : '',
            'cta_label' => $event === 'refus' ? 'Découvrir d\'autres formations' : 'Voir mes formations',
            'year' => date('Y'),
        ];
        extract($d, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/emails/formation.php';
        return (string) ob_get_clean();
    }

    private function log(string $line): void
    {
        $dir = __DIR__ . '/../storage/logs';
        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($dir . '/formations.log', '[' . date('Y-m-d H:i:s') . '] ' . preg_replace('/\s+/', ' ', $line) . "\n", FILE_APPEND | LOCK_EX);
        }
    }
}
