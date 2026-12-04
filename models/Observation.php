<?php
class Observation
{
    public const SYMPTOMES = [
        'taches_feuilles'   => 'Taches sur les feuilles',
        'jaunissement'      => 'Jaunissement',
        'fletrissement'     => 'Flétrissement',
        'pourriture'        => 'Pourriture (fruits, tiges, racines)',
        'moisissure'        => 'Moisissure / duvet',
        'insectes'          => 'Insectes visibles',
        'deformation'       => 'Feuilles déformées / enroulées',
        'chute_feuilles'    => 'Chute de feuilles',
        'retard_croissance' => 'Retard de croissance',
        'autre'             => 'Autre symptôme',
    ];

    public const STATUTS = [
        'ouverte'    => 'Ouverte',
        'conseillee' => 'Conseillée',
        'resolue'    => 'Résolue',
    ];

    private $idObservation;
    private $dateObservation;
    private $description;
    private $photo;
    private $symptomes;
    private $statut;
    private $idParcelleCulture;
    private $idUtilisateur;

    public function __construct($dateObservation, $description, $photo, array $symptomes, $statut, $idParcelleCulture, $idUtilisateur, $idObservation = null)
    {
        $this->idObservation = $idObservation;
        $this->dateObservation = $dateObservation;
        $this->description = $description;
        $this->photo = $photo;
        $this->symptomes = $symptomes;
        $this->statut = $statut;
        $this->idParcelleCulture = $idParcelleCulture;
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getIdObservation() { return $this->idObservation; }
    public function getDateObservation() { return $this->dateObservation; }
    public function getDescription() { return $this->description; }
    public function getPhoto() { return $this->photo; }
    public function getSymptomes() { return $this->symptomes; }
    public function getStatut() { return $this->statut; }
    public function getIdParcelleCulture() { return $this->idParcelleCulture; }
    public function getIdUtilisateur() { return $this->idUtilisateur; }

    public function getSymptomesTexte() { return implode(',', $this->symptomes); }

    public function setIdObservation($idObservation) { $this->idObservation = $idObservation; }
    public function setDateObservation($dateObservation) { $this->dateObservation = $dateObservation; }
    public function setDescription($description) { $this->description = $description; }
    public function setPhoto($photo) { $this->photo = $photo; }
    public function setSymptomes(array $symptomes) { $this->symptomes = $symptomes; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setIdParcelleCulture($idParcelleCulture) { $this->idParcelleCulture = $idParcelleCulture; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }
}
?>
