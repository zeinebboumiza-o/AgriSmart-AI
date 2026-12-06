<?php
// Table de routage du module Formations : 'action' => [Contrôleur, méthode, accès]
// Accès : public | guest | auth | role:<rôle>[,<rôle>] | perm:<code permission>
// Les routes du module (bloc « Formations ») sont identiques à celles d'AgriSmart AI : elles se collent telles quelles dans routes/routes.php du projet principal.
return [
    // --- Socle local (remplace le noyau du projet principal)
    'home'       => ['HomeC', 'home', 'public'],
    'login'      => ['AuthC', 'login', 'guest'],
    'logout'     => ['AuthC', 'logout', 'public'],

    'notifications'          => ['NotificationC', 'index',   'auth'],
    'notification_read'      => ['NotificationC', 'read',    'auth'],
    'notifications_readall'  => ['NotificationC', 'readAll', 'auth'],
    'notification_delete'    => ['NotificationC', 'delete',  'auth'],

    // --- Module « Formations agricoles »
    'formations'               => ['FormationC', 'home',     'role:agriculteur'],
    'formation_show'           => ['FormationC', 'show',     'role:agriculteur'],
    'formation_register'       => ['FormationC', 'register', 'role:agriculteur'],
    'formation_success'        => ['FormationC', 'success',  'role:agriculteur'],
    'mes_formations'           => ['FormationC', 'mine',     'role:agriculteur'],
    'formation_cancel'         => ['FormationC', 'cancel',   'role:agriculteur'],
    'formation_cover'          => ['FormationC', 'cover',    'public'],

    'admin_formations'               => ['FormationAdminC', 'dashboard',     'perm:formations.manage'],
    'admin_formations_gestion'       => ['FormationAdminC', 'gestion',       'perm:formations.manage'],
    'admin_formation_create'         => ['FormationAdminC', 'create',        'perm:formations.manage'],
    'admin_formation_edit'           => ['FormationAdminC', 'edit',          'perm:formations.manage'],
    'admin_formation_delete'         => ['FormationAdminC', 'delete',        'perm:formations.manage'],
    'admin_formation_publish'        => ['FormationAdminC', 'togglePublish', 'perm:formations.manage'],
    'admin_formation_open'           => ['FormationAdminC', 'toggleOpen',    'perm:formations.manage'],
    'admin_inscriptions'             => ['FormationAdminC', 'inscriptions',  'perm:formations.manage'],
    'admin_inscription'              => ['FormationAdminC', 'inscription',   'perm:formations.manage'],
    'admin_inscription_decide'       => ['FormationAdminC', 'decide',        'perm:formations.manage'],
    'admin_formations_stats'         => ['FormationAdminC', 'stats',         'perm:formations.manage'],
    'admin_formations_export'        => ['FormationAdminC', 'export',        'perm:formations.manage'],
    'admin_formations_notifs'        => ['FormationAdminC', 'notifs',        'perm:formations.manage'],
    'admin_formation_notif_retry'    => ['FormationAdminC', 'notifRetry',    'perm:formations.manage'],
    'admin_formation_notif_retry_all' => ['FormationAdminC', 'notifRetryAll', 'perm:formations.manage'],
];
