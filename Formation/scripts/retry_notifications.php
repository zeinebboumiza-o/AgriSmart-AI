<?php
/**
 * Relance les notifications SMS / e-mail des formations restées en échec (ou jamais tentées).
 * Usage (ligne de commande uniquement) :   php scripts/retry_notifications.php
 * À planifier au besoin : cron (Linux) ou Planificateur de tâches Windows (XAMPP : C:\xampp\php\php.exe).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès refusé.');
}
require_once __DIR__ . '/../core/FormationNotifier.php';

$n = new FormationNotifier();
$ch = $n->channels();
echo 'Canaux : e-mail ' . ($ch['email'] ? 'configuré' : 'NON configuré') . ' · SMS ' . ($ch['sms'] ? 'configuré' : 'NON configuré') . PHP_EOL;
$r = $n->retryFailed();
echo "Envoyées : {$r['envoye']} · encore en échec : {$r['echoue']} · ignorées : {$r['ignore']}" . PHP_EOL;
