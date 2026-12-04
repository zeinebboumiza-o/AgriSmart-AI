<?php
require_once __DIR__ . '/../core/BaseController.php';

class HomeC extends BaseController
{
    public function home(): void
    {
        $live = $this->db->query(
            "SELECT
               (SELECT COUNT(*) FROM users WHERE role = 'agriculteur' AND statut = 'actif') AS agriculteurs,
               (SELECT COUNT(*) FROM exploitations) AS exploitations,
               (SELECT COALESCE(SUM(superficie_ha),0) FROM exploitations) AS hectares,
               (SELECT COUNT(*) FROM users WHERE role = 'specialiste' AND statut = 'actif') AS experts"
        )->fetch();
        $this->render('front/home', ['title' => 'AgriSmart AI : Écouter la terre. Décider mieux. Préserver demain.', 'live' => $live], 'public');
    }
}
