<?php
/**
 * Configuration des notifications du module Formations (e-mail SMTP + SMS par API REST).
 *
 * Ordre de priorité des valeurs : variables d'environnement  >  config/notifications.local.php  >  valeurs par défaut ci-dessous.
 * Rien d'autre que des valeurs par défaut non sensibles ne doit figurer dans CE fichier (il est versionné).
 * Vos identifiants se placent dans config/notifications.local.php (ignoré par git, dossier protégé par .htaccess)
 * ou dans des variables d'environnement. Voir docs/MODULE_FORMATIONS.md.
 */
$env = static function (string $key, $default = null) {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
};
$bool = static fn($v): bool => filter_var($v, FILTER_VALIDATE_BOOLEAN);

$cfg = [
    // URL publique du site, utilisée pour les liens dans les e-mails (ex. https://formation.example.tn).
    // Si vide, elle est déduite de la requête en cours.
    'app_url' => $env('AGRI_APP_URL', ''),

    'mail' => [
        'enabled'    => $bool($env('AGRI_MAIL_ENABLED', false)),
        'host'       => $env('AGRI_MAIL_HOST', ''),
        'port'       => (int) $env('AGRI_MAIL_PORT', 587),
        'secure'     => $env('AGRI_MAIL_SECURE', 'tls'),      // 'tls' (STARTTLS, port 587), 'ssl' (port 465) ou 'none' (aucun chiffrement, serveur local de test uniquement)
        'username'   => $env('AGRI_MAIL_USER', ''),
        'password'   => $env('AGRI_MAIL_PASS', ''),
        'from_email' => $env('AGRI_MAIL_FROM', ''),
        'from_name'  => $env('AGRI_MAIL_FROM_NAME', 'AgriSmart AI'),
        'reply_to'   => $env('AGRI_MAIL_REPLY_TO', ''),
        'timeout'    => 8,
    ],

    'sms' => [
        'enabled'      => $bool($env('AGRI_SMS_ENABLED', false)),
        'url'          => $env('AGRI_SMS_URL', ''),             // point d'accès REST du fournisseur
        'method'       => 'POST',
        'format'       => 'json',                               // 'json' ou 'form' (application/x-www-form-urlencoded)
        'country_code' => '216',
        'sender'       => $env('AGRI_SMS_SENDER', 'AgriSmart'),
        // Authentification : 'bearer' | 'header' | 'basic' | 'query' | 'none'
        'auth'         => [
            'type'  => $env('AGRI_SMS_AUTH', 'bearer'),
            'name'  => $env('AGRI_SMS_AUTH_NAME', 'X-Api-Key'),  // nom de l'en-tête ou du paramètre (types header / query)
            'value' => $env('AGRI_SMS_TOKEN', ''),               // jeton / clé ; pour 'basic' : « utilisateur:motdepasse »
        ],
        'headers'      => [],                                   // en-têtes supplémentaires : ['X-Foo' => 'bar']
        // Corps de la requête. Marqueurs remplacés : {to} (E.164, ex. +21622123456), {to_local} (8 chiffres), {message}, {sender}
        'body'         => ['to' => '{to}', 'message' => '{message}', 'sender' => '{sender}'],
        // Lecture de la réponse (chemins « a.b.c » dans le JSON). Le succès = code HTTP 2xx ET, si renseigné, success_path == success_value.
        'success_path'  => '',
        'success_value' => '',
        'id_path'       => 'id',                                // identifiant du message chez le fournisseur
        'error_path'    => 'message',                           // message d'erreur du fournisseur
        'timeout'       => 8,
        'verify_ssl'    => true,
    ],

    // Nombre maximal de tentatives d'envoi par notification (envoi initial + relances manuelles ou planifiées).
    'max_attempts' => 5,
];

$local = __DIR__ . '/notifications.local.php';
if (is_file($local)) {
    $cfg = array_replace_recursive($cfg, (array) require $local);
}
return $cfg;
