<?php
return [

    'farmer' => [
        ['dashboard', 'Accueil', 'home'],
        ['exploitations', 'Exploitations', 'farm'],
        ['parcelles', 'Parcelles', 'field'],
        ['irrigations', 'Irrigation', 'drop'],
        ['diagnostics', 'Diagnostic', 'scan'],
        ['observations', 'Santé des cultures', 'sprout'],
        ['simulateur', 'Simulateur', 'flask'],
        ['rapports', 'Rapports', 'report'],
        ['specialists', 'Trouver un spécialiste', 'expert'],
        ['consultations', 'Mes demandes', 'chat'],
        ['profil', 'Mon profil', 'user'],
    ],

    'admin' => [
        ['admin', 'Tableau de bord', 'grid'],
        ['users', 'Utilisateurs', 'users'],
        ['admin_exploitations', 'Exploitations', 'farm'],
        ['admin_experts', 'Experts', 'expert'],
        ['admin_consultations', 'Demandes & consultations', 'chat'],
        ['admin_observations', 'Santé des cultures', 'sprout'],
        ['admin_sante_stats', 'Efficacité des conseils', 'star'],
        ['admin_alerts', 'Alertes', 'alert'],
        ['admin_reports', 'Rapports & statistiques', 'chart'],
        ['roles', 'Rôles & permissions', 'shield'],
        ['cultures_admin', 'Catalogue cultures', 'leaf'],
        ['maladies', 'Maladies & traitements', 'scan'],
        ['audit', 'Historique des actions', 'history'],
        ['admin_settings', 'Paramètres', 'cog'],
    ],

    'specialist' => [
        ['specialist', 'Tableau de bord', 'grid'],
        ['expert_requests', 'Demandes des agriculteurs', 'inbox'],
        ['expert_history', 'Historique des interventions', 'history'],
        ['expert_observations', 'Observations des cultures', 'sprout'],
        ['mes_conseils', 'Mes conseils', 'chat'],
        ['expert_efficacite', 'Efficacité de mes conseils', 'star'],
        ['diagnostics_spec', 'Diagnostics à valider', 'scan'],
        ['agri_data', 'Agriculteurs & exploitations', 'farm'],
        ['specialist_profile', 'Profil professionnel', 'expert'],
        ['notifications', 'Notifications', 'bell'],
    ],
];
