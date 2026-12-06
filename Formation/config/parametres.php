<?php
return [
    'app_name' => 'AgriSmart AI - Formation',
    'debug'    => (getenv('AGRI_DEBUG') ?: '1') === '1',
    'db' => [
        'host'    => getenv('AGRI_DB_HOST') ?: 'localhost',
        'name'    => getenv('AGRI_DB_NAME') ?: 'agrismart_formation',
        'user'    => getenv('AGRI_DB_USER') ?: 'root',
        'pass'    => getenv('AGRI_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'session_lifetime' => 1800,
    'mail_mode'        => 'log',
];
