<?php
class Recolte
{
    private $id;
    private $idParcelleCulture;
    private $idActivite;
    private $dateRecolte;
    private $quantite;
    private $unite;
    private $qualite;

    public function __construct($idParcelleCulture, $idActivite, $dateRecolte, $quantite, $unite, $qualite)
    {
        $this->idParcelleCulture = $idParcelleCulture;
        $this->idActivite = $idActivite;
        $this->dateRecolte = $dateRecolte;
        $this->quantite = $quantite;
        $this->unite = $unite;
        $this->qualite = $qualite;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }
    public function getIdParcelleCulture() { return $this->idParcelleCulture; }
    public function setIdParcelleCulture($v) { $this->idParcelleCulture = $v; }
    public function getIdActivite() { return $this->idActivite; }
    public function setIdActivite($v) { $this->idActivite = $v; }
    public function getDateRecolte() { return $this->dateRecolte; }
    public function setDateRecolte($v) { $this->dateRecolte = $v; }
    public function getQuantite() { return $this->quantite; }
    public function setQuantite($v) { $this->quantite = $v; }
    public function getUnite() { return $this->unite; }
    public function setUnite($v) { $this->unite = $v; }
    public function getQualite() { return $this->qualite; }
    public function setQualite($v) { $this->qualite = $v; }

    public static function fromArray(array $d)
    {
        return new Recolte(
            trim($d['id_parcelle_culture'] ?? ''),
            trim($d['id_activite'] ?? ''),
            trim($d['date_recolte'] ?? ''),
            trim($d['quantite'] ?? ''),
            trim($d['unite'] ?? ''),
            trim($d['qualite'] ?? '')
        );
    }
}
?>
