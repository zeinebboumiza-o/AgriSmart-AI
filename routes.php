<?php

return [
    'home'       => ['HomeController', 'home', 'public'],
    'login'      => ['AuthController', 'login', 'guest'],
    'register'   => ['AuthController', 'register', 'guest'],
    'forgot'     => ['AuthController', 'forgot', 'guest'],
    'reset'      => ['AuthController', 'reset', 'guest'],
    'logout'     => ['AuthController', 'logout', 'public'],
    'dashboard'  => ['DashboardController', 'farmer', 'role:agriculteur'],
    'admin'      => ['DashboardController', 'admin', 'role:admin'],
    'specialist' => ['DashboardController', 'specialist', 'role:specialiste'],
    // --- Membre 1 : gestion des utilisateurs (admin) ---
    'users'       => ['UserController', 'index',  'perm:users.manage'],
    'user_show'   => ['UserController', 'show',   'perm:users.manage'],
    'user_create' => ['UserController', 'create', 'perm:users.manage'],
    'user_edit'   => ['UserController', 'edit',   'perm:users.manage'],
    'user_delete' => ['UserController', 'delete', 'perm:users.manage'],
    'user_toggle' => ['UserController', 'toggle', 'perm:users.manage'],
    // --- Membre 1 : profil personnel (tous les rôles) ---
    'profil'          => ['ProfileController', 'index',    'perm:profile.edit'],
    'profil_password' => ['ProfileController', 'password', 'perm:profile.edit'],
    // --- Fonctions agriculteur ---
    'exploitations'       => ['ExploitationController', 'index',  'perm:exploitations.manage_own'],
    'exploitation_show'   => ['ExploitationController', 'show',   'perm:exploitations.manage_own'],
    'exploitation_create' => ['ExploitationController', 'create', 'perm:exploitations.manage_own'],
    'exploitation_edit'   => ['ExploitationController', 'edit',   'perm:exploitations.manage_own'],
    'exploitation_delete' => ['ExploitationController', 'delete', 'perm:exploitations.manage_own'],
    'specialists'         => ['SpecialistController',   'directory', 'perm:specialistes.view'],
    // --- Fonctions spécialiste ---
    'specialist_profile'  => ['SpecialistController', 'profile', 'perm:specialiste.profile.edit'],
    'agri_data'           => ['AgriDataController',   'index',   'perm:agri_data.view_all'],
    'agri_farmer'         => ['AgriDataController',   'farmer',  'perm:agri_data.view_all'],
    // --- Observations & conseils (Front Office, espace spécialiste, Back Office) ---
    'observations'       => ['ObservationController', 'index',  'perm:observations.view'],
    'observation_show'   => ['ObservationController', 'show',   'perm:observations.view'],
    'observation_photo'  => ['ObservationController', 'photo',  'perm:observations.view'],
    'observation_create' => ['ObservationController', 'create', 'perm:observations.manage_own'],
    'observation_edit'   => ['ObservationController', 'edit',   'perm:observations.manage_own'],
    'observation_delete' => ['ObservationController', 'delete', 'perm:observations.manage_own'],
    'observation_close'  => ['ObservationController', 'close',  'perm:observations.manage_own'],
    'observation_reopen' => ['ObservationController', 'reopen', 'perm:observations.manage_all'],
    'conseils'           => ['ConseilController', 'index',  'perm:conseils.view'],
    'conseil_create'     => ['ConseilController', 'create', 'perm:conseils.add'],
    'conseil_edit'       => ['ConseilController', 'edit',   'perm:conseils.add'],
    'conseil_delete'     => ['ConseilController', 'delete', 'perm:conseils.add'],
    // --- Notifications (tous les rôles connectés) ---
    'notifications'          => ['NotificationController', 'index',   'auth'],
    'notification_read'      => ['NotificationController', 'read',    'auth'],
    'notifications_readall'  => ['NotificationController', 'readAll', 'auth'],
    'notification_delete'    => ['NotificationController', 'delete',  'auth'],
];
