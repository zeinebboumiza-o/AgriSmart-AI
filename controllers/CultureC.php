<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/Culture.php';

/** Module M2 : catalogue des cultures (administrateur, permission cultures.catalog.manage). */
class CultureC extends BaseController
{
    public function index(): void
    {
        $st = $this->db->query(
            'SELECT c.*, (SELECT COUNT(*) FROM parcelle_cultures pc WHERE pc.culture_id = c.id) AS nb_parcelles FROM cultures c ORDER BY c.categorie, c.nom'
        );
        $this->render('cultures/index', [
            'title' => 'Catalogue des cultures', 'space' => 'admin',
            'items' => array_map(fn(array $r) => Culture::fromArray($r), $st->fetchAll()),
        ], 'app');
    }

    public function create(): void
    {
        $old = ['nom' => '', 'categorie' => '', 'cycle_jours' => '120', 'besoin_eau' => '', 'kc_moyen' => '', 'besoin_engrais' => '0', 'actif' => '1'];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, 0) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                $this->db->prepare(
                    'INSERT INTO cultures (nom, categorie, cycle_jours, besoin_eau_m3_ha_saison, kc_moyen, besoin_engrais_dt_ha, actif)
                     VALUES (:n,:c,:cy,:be,:kc,:bg,:a)'
                )->execute($this->params($old));
                $this->audit('culture_create', $old['nom']);
                flash('success', 'Culture « ' . $old['nom'] . ' » ajoutée au catalogue.');
                redirect('cultures_admin');
            }
        }
        $this->form(null, $old, $errors);
    }

    public function edit(): void
    {
        $x = $this->find((int) ($_GET['id'] ?? 0));
        $old = ['nom' => $x->getNom(), 'categorie' => $x->getCategorie(), 'cycle_jours' => (string) $x->getCycleJours(), 'besoin_eau' => (string) $x->getBesoinEau(),
            'kc_moyen' => $x->getKcMoyen() !== null ? (string) $x->getKcMoyen() : '', 'besoin_engrais' => (string) $x->getBesoinEngrais(), 'actif' => $x->isActif() ? '1' : '0'];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->posted($_POST);
            $errors = $this->csrfOk($_POST) ? $this->validate($old, $x->getId()) : ['Jeton de sécurité invalide. Veuillez réessayer.'];
            if (!$errors) {
                // Valeurs modifiées par un administrateur : elles ne sont plus de simples hypothèses de démonstration.
                $this->db->prepare(
                    'UPDATE cultures SET nom=:n, categorie=:c, cycle_jours=:cy, besoin_eau_m3_ha_saison=:be, kc_moyen=:kc, besoin_engrais_dt_ha=:bg, actif=:a, statut_valeur=\'valide\' WHERE id=:id'
                )->execute($this->params($old) + ['id' => $x->getId()]);
                $this->audit('culture_update', $old['nom']);
                flash('success', 'Culture mise à jour.');
                redirect('cultures_admin');
            }
        }
        $this->form($x, $old, $errors);
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect('cultures_admin');
        }
        $x = $this->find((int) ($_POST['id'] ?? 0));
        if ($x->getNbParcelles() > 0) {
            flash('error', 'Impossible de supprimer « ' . $x->getNom() . ' » : elle est utilisée sur ' . $x->getNbParcelles() . ' parcelle(s). Désactivez-la plutôt.');
            redirect('cultures_admin');
        }
        $this->db->prepare('DELETE FROM cultures WHERE id = :id')->execute(['id' => $x->getId()]);
        $this->audit('culture_delete', $x->getNom());
        flash('success', 'Culture « ' . $x->getNom() . ' » supprimée.');
        redirect('cultures_admin');
    }

    private function find(int $id): Culture
    {
        $st = $this->db->prepare('SELECT c.*, (SELECT COUNT(*) FROM parcelle_cultures pc WHERE pc.culture_id = c.id) AS nb_parcelles FROM cultures c WHERE c.id = :id');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        if (!$row) {
            http_response_code(404);
            die('404 - Culture introuvable');
        }
        return Culture::fromArray($row);
    }

    private function form(?Culture $x, array $old, array $errors): void
    {
        $this->render('cultures/form', ['title' => $x ? 'Modifier la culture' : 'Nouvelle culture', 'space' => 'admin', 'x' => $x, 'old' => $old, 'errors' => $errors], 'app');
    }

    private function posted(array $p): array
    {
        $t = fn($k) => is_string($p[$k] ?? null) ? trim(str_replace(',', '.', $p[$k])) : '';
        return ['nom' => is_string($p['nom'] ?? null) ? trim($p['nom']) : '', 'categorie' => $t('categorie'), 'cycle_jours' => $t('cycle_jours'),
            'besoin_eau' => $t('besoin_eau'), 'kc_moyen' => $t('kc_moyen'), 'besoin_engrais' => $t('besoin_engrais'), 'actif' => !empty($p['actif']) ? '1' : '0'];
    }

    private function params(array $d): array
    {
        return ['n' => $d['nom'], 'c' => $d['categorie'], 'cy' => (int) $d['cycle_jours'], 'be' => $d['besoin_eau'],
            'kc' => $d['kc_moyen'] !== '' ? $d['kc_moyen'] : null, 'bg' => $d['besoin_engrais'] !== '' ? $d['besoin_engrais'] : 0, 'a' => (int) $d['actif']];
    }

    private function validate(array $d, int $selfId): array
    {
        $e = [];
        if (str_len($d['nom']) < 2 || str_len($d['nom']) > 80) { $e[] = 'Le nom doit contenir de 2 à 80 caractères.'; }
        if (!isset(Culture::CATEGORIES[$d['categorie']])) { $e[] = 'Catégorie invalide.'; }
        if (!ctype_digit($d['cycle_jours']) || (int) $d['cycle_jours'] < 1 || (int) $d['cycle_jours'] > 1500) { $e[] = 'Le cycle doit être un nombre de jours entre 1 et 1500.'; }
        if (!is_numeric($d['besoin_eau']) || (float) $d['besoin_eau'] < 0) { $e[] = 'Le besoin en eau (m³/ha/saison) doit être un nombre positif.'; }
        if ($d['kc_moyen'] !== '' && (!is_numeric($d['kc_moyen']) || (float) $d['kc_moyen'] < 0 || (float) $d['kc_moyen'] > 2)) { $e[] = 'Le Kc moyen doit être compris entre 0 et 2.'; }
        if ($d['besoin_engrais'] !== '' && (!is_numeric($d['besoin_engrais']) || (float) $d['besoin_engrais'] < 0)) { $e[] = 'Le besoin en engrais doit être un nombre positif.'; }
        if (!$e) {
            $s = $this->db->prepare('SELECT id FROM cultures WHERE nom = :n AND id <> :id LIMIT 1');
            $s->execute(['n' => $d['nom'], 'id' => $selfId]);
            if ($s->fetch()) { $e[] = 'Une culture porte déjà ce nom.'; }
        }
        return $e;
    }
}
