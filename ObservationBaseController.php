<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ObservationModel.php';
require_once __DIR__ . '/../models/ConseilModel.php';

abstract class ObservationBaseController extends BaseController
{
    protected const FROM_OBSERVATION = '
        FROM observations o
        JOIN parcelle_cultures pc ON pc.id = o.idParcelleCulture
        JOIN cultures c           ON c.id  = pc.culture_id
        JOIN parcelles p          ON p.id  = pc.parcelle_id
        JOIN exploitations e      ON e.id  = p.exploitation_id
        JOIN users u              ON u.id  = o.idUtilisateur';

    protected const SELECT_OBSERVATION = "
        SELECT o.*, c.nom AS culture_nom, p.nom AS parcelle_nom, e.nom AS exploitation_nom,
               e.user_id AS proprietaire_id, pc.date_semis,
               COALESCE(NULLIF(TRIM(CONCAT_WS(' ', u.prenom, u.nom)), ''), u.username) AS auteur_nom,
               (SELECT COUNT(*) FROM conseils k WHERE k.idObservation = o.idObservation) AS nb_conseils";

   
    protected function observationOr404(int $id): ObservationModel
    {
        $sql = self::SELECT_OBSERVATION . self::FROM_OBSERVATION . ' WHERE o.idObservation = :id';
        $params = ['id' => $id];
        if (!self::can('observations.view_all')) {
            $sql .= ' AND e.user_id = :moi';
            $params['moi'] = self::currentUserId();
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $row = $st->fetch();
        if (!$row) {
            $this->introuvable('Observation introuvable');
        }
        return ObservationModel::fromArray($row);
    }

    protected function introuvable(string $message): never
    {
        http_response_code(404);
        die('404 - ' . e($message));
    }


    protected function synchroniserStatut(int $idObservation): void
    {
        $this->db->prepare(
            "UPDATE observations SET statut = IF(EXISTS(SELECT 1 FROM conseils WHERE idObservation = :a), 'conseillee', 'en_attente')
             WHERE idObservation = :b AND statut <> 'cloturee'"
        )->execute(['a' => $idObservation, 'b' => $idObservation]);
    }

    /** Toute écriture : POST + jeton CSRF. Sinon retour à la liste. */
    protected function exigerPost(string $retour): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect($retour);
        }
        if (!$this->csrfOk($_POST)) {
            flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
            redirect($retour);
        }
    }

    /** Texte saisi : chaîne, sans espaces autour, fins de ligne normalisées. */
    protected function texte(array $source, string $cle): string
    {
        return is_string($source[$cle] ?? null) ? trim(str_replace("\r\n", "\n", $source[$cle])) : '';
    }

    /** Longueur entre $min et $max, avec au moins 3 lettres (refuse « 1111111111 » ou « !!!!! »). */
    protected function controlerTexte(string $valeur, string $libelle, int $min, int $max): ?string
    {
        $n = str_len($valeur);
        if ($n < $min || $n > $max) {
            return "$libelle : de $min à $max caractères.";
        }
        if (preg_match_all('/\p{L}/u', $valeur) < 3) {
            return "$libelle : le texte doit contenir des mots.";
        }
        return null;
    }

    /** Motif LIKE avec échappement des caractères spéciaux. */
    protected function motif(string $q): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    }
}
