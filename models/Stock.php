<?php
class Stock
{
    public const NORMAL = 'normal';
    public const FAIBLE = 'faible';
    public const RUPTURE = 'rupture';

    private int $id = 0;
    private int $idIntrant = 0;
    private int $idExploitation = 0;
    private float $quantite = 0.0;
    private float $seuil = 0.0;
    private string $dateMiseAJour = '';

    private string $intrantNom = '';
    private string $categorie = '';
    private string $unite = '';
    private string $exploitationNom = '';

    public function __construct(
        int $id = 0,
        int $idIntrant = 0,
        int $idExploitation = 0,
        float $quantite = 0.0,
        float $seuil = 0.0,
        string $dateMiseAJour = '',
        string $intrantNom = '',
        string $categorie = '',
        string $unite = '',
        string $exploitationNom = ''
    ) {
        $this->id = $id;
        $this->idIntrant = $idIntrant;
        $this->idExploitation = $idExploitation;
        $this->quantite = $quantite;
        $this->seuil = $seuil;
        $this->dateMiseAJour = $dateMiseAJour;
        $this->intrantNom = $intrantNom;
        $this->categorie = $categorie;
        $this->unite = $unite;
        $this->exploitationNom = $exploitationNom;
    }

    public function getId(): int { return $this->id; }
    public function getIdIntrant(): int { return $this->idIntrant; }
    public function getIdExploitation(): int { return $this->idExploitation; }
    public function getQuantite(): float { return $this->quantite; }
    public function getSeuil(): float { return $this->seuil; }
    public function getDateMiseAJour(): string { return $this->dateMiseAJour; }
    public function getIntrantNom(): string { return $this->intrantNom; }
    public function getCategorie(): string { return $this->categorie; }
    public function getCategorieLabel(): string { return Intrant::CATEGORIES[$this->categorie] ?? $this->categorie; }
    public function getUnite(): string { return $this->unite; }
    public function getExploitationNom(): string { return $this->exploitationNom; }

    public function setId(int $v): void { $this->id = $v; }
    public function setIdIntrant(int $v): void { $this->idIntrant = $v; }
    public function setIdExploitation(int $v): void { $this->idExploitation = $v; }
    public function setQuantite(float $v): void { $this->quantite = $v; }
    public function setSeuil(float $v): void { $this->seuil = $v; }
    public function setDateMiseAJour(string $v): void { $this->dateMiseAJour = $v; }
    public function setIntrantNom(string $v): void { $this->intrantNom = $v; }
    public function setCategorie(string $v): void { $this->categorie = $v; }
    public function setUnite(string $v): void { $this->unite = $v; }
    public function setExploitationNom(string $v): void { $this->exploitationNom = $v; }

    public static function computeStatut(float $quantite, float $seuil): string
    {
        if ($quantite <= 0) {
            return self::RUPTURE;
        }
        return $quantite <= $seuil ? self::FAIBLE : self::NORMAL;
    }

    public static function gravite(string $statut): int
    {
        return [self::NORMAL => 0, self::FAIBLE => 1, self::RUPTURE => 2][$statut] ?? 0;
    }

    public function getStatut(): string { return self::computeStatut($this->quantite, $this->seuil); }

    public static function fromArray(array $row): self
    {
        $x = new self();
        $x->setId((int) ($row['id_stock'] ?? 0));
        $x->setIdIntrant((int) ($row['id_intrant'] ?? 0));
        $x->setIdExploitation((int) ($row['id_exploitation'] ?? 0));
        $x->setQuantite((float) ($row['quantite_disponible'] ?? 0));
        $x->setSeuil((float) ($row['seuil_alerte'] ?? 0));
        $x->setDateMiseAJour((string) ($row['date_mise_a_jour'] ?? ''));
        $x->setIntrantNom((string) ($row['nom_intrant'] ?? ''));
        $x->setCategorie((string) ($row['categorie'] ?? ''));
        $x->setUnite((string) ($row['unite'] ?? ''));
        $x->setExploitationNom((string) ($row['exploitation_nom'] ?? ''));
        return $x;
    }
}
