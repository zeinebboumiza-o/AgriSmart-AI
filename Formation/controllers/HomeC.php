<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/formations_helpers.php';

/** Page d'accueil publique du module : trois prochaines formations publiées (même requête que la section « Formations » de l'accueil d'AgriSmart AI). */
class HomeC extends BaseController
{
    public function home(): void
    {
        $formations = [];
        try {
            $formations = $this->db->query(
                "SELECT f.*, (SELECT COUNT(*) FROM inscriptions_formations i WHERE i.formation_id = f.id AND i.statut IN ('en_attente','confirmee')) AS reserved
                 FROM formations f WHERE f.statut_publication = 'publiee' AND f.archived_at IS NULL AND f.date_fin >= NOW() ORDER BY f.date_debut ASC LIMIT 3"
            )->fetchAll();
        } catch (PDOException $e) {
            // base non installée : la section est simplement masquée (le message d'installation s'affiche sur les pages protégées)
        }
        $this->render('front/home', [
            'title' => 'Formations agricoles : AgriSmart AI', 'formations' => $formations, 'extraCss' => ['formations.css'],
        ], 'public');
    }
}
