<?php
/**
 * Menus latéraux par espace. Un lien n'est affiché que si sa route existe ET si l'utilisateur
 * a l'accès (le contrôle réel reste côté serveur, dans index.php).
 * [action, libellé, icône]
 */
return [
    'farmer' => [
        ['dashboard', 'Accueil', 'home'],
        ['exploitations', 'Exploitations', 'field'],
        ['parcelles', 'Parcelles & cultures', 'leaf'],
        ['irrigations', 'Irrigation', 'drop'],
        ['observations', 'Mes observations', 'scan'],
        ['conseils', 'Conseils reçus', 'check'],
        ['diagnostics', 'Scanner une feuille', 'scan'],
        ['simulateur', 'Simulateur « Et si… ? »', 'flask'],
        ['recoltes', 'Récoltes', 'bars'],
        ['depenses', 'Dépenses', 'coin'],
        ['rapports', 'Rapports', 'bars'],
        ['specialists', 'Trouver un spécialiste', 'users'],
        ['notifications', 'Notifications', 'bell'],
        ['profil', 'Mon profil', 'users'],
    ],
    'admin' => [
        ['admin', 'Tableau de bord', 'home'],
        ['users', 'Utilisateurs', 'users'],
        ['observations', 'Observations', 'scan'],
        ['conseils', 'Conseils', 'check'],
        ['roles', 'Rôles & permissions', 'shield'],
        ['cultures_admin', 'Catalogue cultures', 'leaf'],
        ['maladies', 'Maladies & traitements', 'scan'],
        ['diagnostics_admin', 'Analyses IA', 'bars'],
        ['parametres', 'Paramètres & seuils', 'cog'],
        ['audit', 'Historique des actions', 'check'],
        ['notifications', 'Notifications', 'bell'],
        ['profil', 'Mon profil', 'users'],
    ],
    'specialist' => [
        ['specialist', 'Accueil', 'home'],
        ['diagnostics_spec', 'Diagnostics à valider', 'scan'],
        ['agri_data', 'Données agricoles', 'field'],
        ['observations', 'Observations', 'scan'],
        ['conseils', 'Mes conseils', 'check'],
        ['specialist_profile', 'Mon profil professionnel', 'shield'],
        ['notifications', 'Notifications', 'bell'],
        ['profil', 'Mon profil', 'users'],
    ],
];
