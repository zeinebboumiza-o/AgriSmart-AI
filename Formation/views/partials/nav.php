<?php
// Entrées de navigation du module Formations (même structure que le projet principal : espace => [action, libellé, icône]).
// Le layout masque automatiquement toute entrée dont la route n'existe pas (route_exists()).
return [

    'farmer' => [
        ['formations', 'Formations agricoles', 'cap'],
    ],

    'admin' => [
        ['admin_formations', 'Dashboard formations', 'cap'],
        ['admin_formations_gestion', 'Gestion des formations', 'book'],
        ['admin_inscriptions', 'Inscriptions', 'users'],
        ['admin_formations_stats', 'Stats formations', 'bars'],
        ['admin_formations_notifs', 'Notifications SMS/e-mail', 'send'],
    ],

];
