<?php
class Intrant
{
    public const CATEGORIES = [
        'semences' => 'Semences et plants',
        'engrais' => 'Engrais',
        'phytosanitaires' => 'Produits phytosanitaires',
        'amendements' => 'Amendements du sol',
        'carburant' => 'Carburant et lubrifiants',
        'alimentation' => 'Alimentation animale',
        'materiel' => 'Petit matériel',
        'autre' => 'Autre',
    ];

    public const UNITES = ['kg', 'g', 'tonne', 'litre', 'ml', 'sac', 'bidon', 'bouteille', 'boîte', 'sachet', 'unité'];

    private int $id = 0;
    private int $userId = 0;
    private string $nom = '';
    private string $categorie = '';
    private string $unite = '';
    private string $description = '';
    private string $createdAt = '';
    private int $nbStocks = 0;

    public function __construct(
        int $id = 0,
        int $userId = 0,
        string $nom = '',
        string $categorie = '',
        string $unite = '',
        string $description = '',
        string $createdAt = '',
        int $nbStocks = 0
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->nom = $nom;
        $this->categorie = $categorie;
        $this->unite = $unite;
        $this->description = $description;
        $this->createdAt = $createdAt;
        $this->nbStocks = $nbStocks;
    }

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getNom(): string { return $this->nom; }
    public function getCategorie(): string { return $this->categorie; }
    public function getCategorieLabel(): string { return self::CATEGORIES[$this->categorie] ?? $this->categorie; }
    public function getUnite(): string { return $this->unite; }
    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getNbStocks(): int { return $this->nbStocks; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setCategorie(string $v): void { $this->categorie = $v; }
    public function setUnite(string $v): void { $this->unite = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setNbStocks(int $v): void { $this->nbStocks = $v; }

    public static function fromArray(array $row): self
    {
        $x = new self();
        $x->setId((int) ($row['id_intrant'] ?? 0));
        $x->setUserId((int) ($row['user_id'] ?? 0));
        $x->setNom((string) ($row['nom_intrant'] ?? ''));
        $x->setCategorie((string) ($row['categorie'] ?? ''));
        $x->setUnite((string) ($row['unite'] ?? ''));
        $x->setDescription((string) ($row['description'] ?? ''));
        $x->setCreatedAt((string) ($row['created_at'] ?? ''));
        $x->setNbStocks((int) ($row['nb_stocks'] ?? 0));
        return $x;
    }
}
