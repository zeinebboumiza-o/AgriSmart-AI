<?php
return [
    'home'       => ['HomeC', 'home', 'public'],
    'login'      => ['AuthC', 'login', 'guest'],
    'register'   => ['AuthC', 'register', 'guest'],
    'forgot'     => ['AuthC', 'forgot', 'guest'],
    'reset'      => ['AuthC', 'reset', 'guest'],
    'logout'     => ['AuthC', 'logout', 'public'],
    'dashboard'  => ['DashboardC', 'farmer', 'role:agriculteur'],
    'admin'      => ['DashboardC', 'admin', 'role:admin'],
    'specialist' => ['DashboardC', 'specialist', 'role:specialiste'],

    'users'       => ['UserC', 'index',  'perm:users.manage'],
    'user_show'   => ['UserC', 'show',   'perm:users.manage'],
    'user_create' => ['UserC', 'create', 'perm:users.manage'],
    'user_edit'   => ['UserC', 'edit',   'perm:users.manage'],
    'user_delete' => ['UserC', 'delete', 'perm:users.manage'],
    'user_toggle' => ['UserC', 'toggle', 'perm:users.manage'],

    'profil'          => ['ProfileC', 'index',    'perm:profile.edit'],
    'profil_password' => ['ProfileC', 'password', 'perm:profile.edit'],

    'exploitations'       => ['ExploitationC', 'index',  'perm:exploitations.manage_own'],
    'exploitation_show'   => ['ExploitationC', 'show',   'perm:exploitations.manage_own'],
    'exploitation_create' => ['ExploitationC', 'create', 'perm:exploitations.manage_own'],
    'exploitation_edit'   => ['ExploitationC', 'edit',   'perm:exploitations.manage_own'],
    'exploitation_delete' => ['ExploitationC', 'delete', 'perm:exploitations.manage_own'],
    'specialists'         => ['SpecialistC',   'directory', 'perm:specialistes.view'],

    'specialist_profile'  => ['SpecialistC', 'profile', 'perm:specialiste.profile.edit'],
    'agri_data'           => ['AgriDataC',   'index',   'perm:agri_data.view_all'],
    'agri_farmer'         => ['AgriDataC',   'farmer',  'perm:agri_data.view_all'],

    'notifications'          => ['NotificationC', 'index',   'auth'],
    'notification_read'      => ['NotificationC', 'read',    'auth'],
    'notifications_readall'  => ['NotificationC', 'readAll', 'auth'],
    'notification_delete'    => ['NotificationC', 'delete',  'auth'],

    'consultations'        => ['ConsultationC', 'farmerIndex',  'role:agriculteur'],
    'consultation_create'  => ['ConsultationC', 'farmerCreate', 'role:agriculteur'],
    'consultation_show'    => ['ConsultationC', 'farmerShow',   'role:agriculteur'],
    'consultation_close'   => ['ConsultationC', 'farmerClose',  'role:agriculteur'],

    'expert_requests'      => ['ConsultationC', 'expertIndex',   'role:specialiste'],
    'expert_request'       => ['ConsultationC', 'expertShow',    'role:specialiste'],
    'expert_take'          => ['ConsultationC', 'expertTake',    'role:specialiste'],
    'expert_reply'         => ['ConsultationC', 'expertReply',   'role:specialiste'],
    'expert_history'       => ['ConsultationC', 'expertHistory', 'role:specialiste'],

    'admin_exploitations'  => ['AdminC', 'exploitations', 'role:admin'],
    'admin_exploitation'   => ['AdminC', 'exploitation',  'role:admin'],
    'admin_experts'        => ['AdminC', 'experts',       'role:admin'],
    'admin_consultations'  => ['AdminC', 'consultations', 'role:admin'],
    'admin_consultation'   => ['AdminC', 'consultation',  'role:admin'],
    'admin_alerts'         => ['AdminC', 'alerts',        'role:admin'],
    'admin_broadcast'      => ['AdminC', 'broadcast',     'role:admin'],
    'admin_reports'        => ['AdminC', 'reports',       'role:admin'],
    'admin_settings'       => ['AdminC', 'settings',      'perm:settings.manage'],
];
