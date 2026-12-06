<?php
class Activite
{
    private $id;
    private $typeActivite;
    private $description;
    private $datePrevue;
    private $statut;
    private $idParcelleCulture;

    public function __construct($typeActivite, $description, $datePrevue, $statut, $idParcelleCulture)
    {
        $this->typeActivite = $typeActivite;
        $this->description = $description;
        $this->datePrevue = $datePrevue;
        $this->statut = $statut;
        $this->idParcelleCulture = $idParcelleCulture;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }
    public function getTypeActivite() { return $this->typeActivite; }
    public function setTypeActivite($v) { $this->typeActivite = $v; }
    public function getDescription() { return $this->description; }
    public function setDescription($v) { $this->description = $v; }
    public function getDatePrevue() { return $this->datePrevue; }
    public function setDatePrevue($v) { $this->datePrevue = $v; }
    public function getStatut() { return $this->statut; }
    public function setStatut($v) { $this->statut = $v; }
    public function getIdParcelleCulture() { return $this->idParcelleCulture; }
    public function setIdParcelleCulture($v) { $this->idParcelleCulture = $v; }

    public static function fromArray(array $d)
    {
        return new Activite(
            trim($d['type_activite'] ?? ''),
            trim($d['description'] ?? ''),
            trim($d['date_prevue'] ?? ''),
            trim($d['statut'] ?? ''),
            trim($d['id_parcelle_culture'] ?? '')
        );
    }
}
?>
