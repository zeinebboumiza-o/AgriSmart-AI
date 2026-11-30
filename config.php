<?php

return [
    'app_name' => 'AgriSmart AI',
    'debug'    => (getenv('AGRI_DEBUG') ?: '1') === '1',   // false en production
    'db' => [
        'host'    => getenv('AGRI_DB_HOST') ?: 'localhost',
        'name'    => getenv('AGRI_DB_NAME') ?: 'agrismart_ai',
        'user'    => getenv('AGRI_DB_USER') ?: 'root',
        'pass'    => getenv('AGRI_DB_PASS') ?: '',          // mot de passe MySQL XAMPP : vide par défaut
        'charset' => 'utf8mb4',
    ],
    'session_lifetime' => 1800,                              // 30 minutes d'inactivité (workshop 5.5)
    'mail_mode'        => 'log',                             // 'log' : écrit dans models/logs/mail.log
];
