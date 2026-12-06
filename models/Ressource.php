<?php
class Ressource
{
    private $id;
    private $idActivite;
    private $nom;
    private $typeRessource;
    private $quantiteNecessaire;
    private $unite;
    private $idProduit;

    public function __construct($idActivite, $nom, $typeRessource, $quantiteNecessaire, $unite, $idProduit)
    {
        $this->idActivite = $idActivite;
        $this->nom = $nom;
        $this->typeRessource = $typeRessource;
        $this->quantiteNecessaire = $quantiteNecessaire;
        $this->unite = $unite;
        $this->idProduit = $idProduit;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }
    public function getIdActivite() { return $this->idActivite; }
    public function setIdActivite($v) { $this->idActivite = $v; }
    public function getNom() { return $this->nom; }
    public function setNom($v) { $this->nom = $v; }
    public function getTypeRessource() { return $this->typeRessource; }
    public function setTypeRessource($v) { $this->typeRessource = $v; }
    public function getQuantiteNecessaire() { return $this->quantiteNecessaire; }
    public function setQuantiteNecessaire($v) { $this->quantiteNecessaire = $v; }
    public function getUnite() { return $this->unite; }
    public function setUnite($v) { $this->unite = $v; }
    public function getIdProduit() { return $this->idProduit; }
    public function setIdProduit($v) { $this->idProduit = $v; }

    public static function fromArray(array $d)
    {
        return new Ressource(
            trim($d['id_activite'] ?? ''),
            trim($d['nom'] ?? ''),
            trim($d['type_ressource'] ?? ''),
            trim($d['quantite_necessaire'] ?? ''),
            trim($d['unite'] ?? ''),
            trim($d['id_produit'] ?? '')
        );
    }
}
?>
