<?php
/**
 * Envoi d'e-mails via PHPMailer (SMTP). Les identifiants viennent de config/notifications.php
 * (variables d'environnement ou config/notifications.local.php) : jamais dans le code public.
 * Si le SMTP n'est pas configuré, send() renvoie une erreur explicite et n'envoie rien.
 */
class MailGateway
{
    private array $c;

    public function __construct(?array $config = null)
    {
        $this->c = $config ?? (require __DIR__ . '/../config/notifications.php')['mail'];
    }

    public function isConfigured(): bool
    {
        return !empty($this->c['enabled']) && $this->c['host'] !== '' && filter_var($this->c['from_email'], FILTER_VALIDATE_EMAIL) !== false;
    }

    /** @return array{ok:bool,id:?string,error:?string} */
    public function send(string $to, string $toName, string $subject, string $html, string $text, ?string $logoPath = null): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'id' => null, 'error' => 'Canal e-mail non configuré (voir docs/MODULE_FORMATIONS.md).'];
        }
        require_once __DIR__ . '/../lib/phpmailer/Exception.php';
        require_once __DIR__ . '/../lib/phpmailer/PHPMailer.php';
        require_once __DIR__ . '/../lib/phpmailer/SMTP.php';
        try {
            $m = new PHPMailer\PHPMailer\PHPMailer(true);
            $m->isSMTP();
            $m->Host = $this->c['host'];
            $m->Port = (int) $this->c['port'];
            $secure = (string) $this->c['secure'];
            if ($secure === 'none') { $secure = ''; }
            $m->SMTPSecure = $secure === 'ssl' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : ($secure === 'tls' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : '');
            $m->SMTPAutoTLS = $secure === 'tls';
            if ($this->c['username'] !== '') {
                $m->SMTPAuth = true;
                $m->Username = $this->c['username'];
                $m->Password = $this->c['password'];
            }
            $m->Timeout = max(3, (int) $this->c['timeout']);
            $m->CharSet = 'UTF-8';
            $m->Encoding = 'base64';
            $m->setFrom($this->c['from_email'], $this->c['from_name']);
            if (filter_var($this->c['reply_to'], FILTER_VALIDATE_EMAIL)) {
                $m->addReplyTo($this->c['reply_to']);
            }
            $m->addAddress($to, $toName);
            $m->Subject = $subject;
            $m->isHTML(true);
            if ($logoPath && is_file($logoPath)) {
                $m->addEmbeddedImage($logoPath, 'agrismart-logo', 'logo.png', 'base64', 'image/png');
            }
            $m->Body = $html;
            $m->AltBody = $text;
            $m->send();
            return ['ok' => true, 'id' => substr(trim((string) $m->getLastMessageID(), '<>'), 0, 120), 'error' => null];
        } catch (\Throwable $e) {
            $msg = isset($m) && $m->ErrorInfo ? $m->ErrorInfo : $e->getMessage();
            return ['ok' => false, 'id' => null, 'error' => substr('Échec SMTP : ' . $msg, 0, 480)];
        }
    }
}
