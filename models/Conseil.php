<?php
class Conseil
{
    public const TYPES = [
        'traitement'    => 'Traitement',
        'prevention'    => 'Prévention',
        'irrigation'    => 'Irrigation',
        'fertilisation' => 'Fertilisation',
        'surveillance'  => 'Surveillance',
    ];

    public const EFFICACITES = [
        'efficace'   => 'Efficace',
        'partiel'    => 'Partiellement efficace',
        'inefficace' => 'Inefficace',
    ];

    private $idConseil;
    private $contenu;
    private $dateConseil;
    private $typeConseil;
    private $idObservation;
    private $idUtilisateur;

    private $applique;
    private $efficacite;
    private $commentaireRetour;
    private $dateRetour;

    public function __construct($contenu, $dateConseil, $typeConseil, $idObservation, $idUtilisateur, $idConseil = null)
    {
        $this->idConseil = $idConseil;
        $this->contenu = $contenu;
        $this->dateConseil = $dateConseil;
        $this->typeConseil = $typeConseil;
        $this->idObservation = $idObservation;
        $this->idUtilisateur = $idUtilisateur;
        $this->applique = null;
        $this->efficacite = null;
        $this->commentaireRetour = null;
        $this->dateRetour = null;
    }

    public function getIdConseil() { return $this->idConseil; }
    public function getContenu() { return $this->contenu; }
    public function getDateConseil() { return $this->dateConseil; }
    public function getTypeConseil() { return $this->typeConseil; }
    public function getIdObservation() { return $this->idObservation; }
    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function getApplique() { return $this->applique; }
    public function getEfficacite() { return $this->efficacite; }
    public function getCommentaireRetour() { return $this->commentaireRetour; }
    public function getDateRetour() { return $this->dateRetour; }

    public function setIdConseil($idConseil) { $this->idConseil = $idConseil; }
    public function setContenu($contenu) { $this->contenu = $contenu; }
    public function setDateConseil($dateConseil) { $this->dateConseil = $dateConseil; }
    public function setTypeConseil($typeConseil) { $this->typeConseil = $typeConseil; }
    public function setIdObservation($idObservation) { $this->idObservation = $idObservation; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }
    public function setApplique($applique) { $this->applique = $applique; }
    public function setEfficacite($efficacite) { $this->efficacite = $efficacite; }
    public function setCommentaireRetour($commentaireRetour) { $this->commentaireRetour = $commentaireRetour; }
    public function setDateRetour($dateRetour) { $this->dateRetour = $dateRetour; }
}
?>
