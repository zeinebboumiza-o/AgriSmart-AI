<?php
/** Module M2 : une parcelle appartient à une exploitation (table `parcelles`). */
class Parcelle
{
    public const TYPES_SOL = ['sableux' => 'Sableux', 'limoneux' => 'Limoneux', 'argileux' => 'Argileux', 'calcaire' => 'Calcaire', 'autre' => 'Autre'];
    public const SOURCES_EAU = ['puits' => 'Puits', 'forage' => 'Forage', 'reseau_sonede' => 'Réseau SONEDE', 'barrage_cra' => 'Barrage / CRDA', 'pluvial' => 'Pluvial', 'autre' => 'Autre'];
    public const METHODES = ['goutte_a_goutte' => 'Goutte-à-goutte', 'aspersion' => 'Aspersion', 'gravitaire' => 'Gravitaire', 'aucune' => 'Aucune'];
    public const STATUTS = ['active' => 'Active', 'en_jachere' => 'En jachère', 'archivee' => 'Archivée'];

    private int $id = 0;
    private int $exploitationId = 0;
    private string $exploitationNom = '';
    private string $nom = '';
    private float $surfaceHa = 0.0;
    private string $typeSol = 'limoneux';
    private string $sourceEau = 'puits';
    private string $methodeIrrigation = 'goutte_a_goutte';
    private ?string $latitude = null;
    private ?string $longitude = null;
    private string $statut = 'active';
    private string $createdAt = '';
    private int $nbCultures = 0;
    private float $surfaceCultivee = 0.0;

    public function getId(): int { return $this->id; }
    public function getExploitationId(): int { return $this->exploitationId; }
    public function getExploitationNom(): string { return $this->exploitationNom; }
    public function getNom(): string { return $this->nom; }
    public function getSurfaceHa(): float { return $this->surfaceHa; }
    public function getTypeSol(): string { return $this->typeSol; }
    public function getTypeSolLabel(): string { return self::TYPES_SOL[$this->typeSol] ?? $this->typeSol; }
    public function getSourceEau(): string { return $this->sourceEau; }
    public function getSourceEauLabel(): string { return self::SOURCES_EAU[$this->sourceEau] ?? $this->sourceEau; }
    public function getMethodeIrrigation(): string { return $this->methodeIrrigation; }
    public function getMethodeLabel(): string { return self::METHODES[$this->methodeIrrigation] ?? $this->methodeIrrigation; }
    public function getLatitude(): ?string { return $this->latitude; }
    public function getLongitude(): ?string { return $this->longitude; }
    public function getStatut(): string { return $this->statut; }
    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getNbCultures(): int { return $this->nbCultures; }
    public function getSurfaceCultivee(): float { return $this->surfaceCultivee; }
    public function getSurfaceLibre(): float { return max(0.0, $this->surfaceHa - $this->surfaceCultivee); }

    public static function fromArray(array $r): self
    {
        $x = new self();
        $x->id = (int) ($r['id'] ?? 0);
        $x->exploitationId = (int) ($r['exploitation_id'] ?? 0);
        $x->exploitationNom = (string) ($r['exploitation_nom'] ?? '');
        $x->nom = (string) ($r['nom'] ?? '');
        $x->surfaceHa = (float) ($r['surface_ha'] ?? 0);
        $x->typeSol = (string) ($r['type_sol'] ?? 'limoneux');
        $x->sourceEau = (string) ($r['source_eau'] ?? 'puits');
        $x->methodeIrrigation = (string) ($r['methode_irrigation'] ?? 'goutte_a_goutte');
        $x->latitude = isset($r['latitude']) ? (string) $r['latitude'] : null;
        $x->longitude = isset($r['longitude']) ? (string) $r['longitude'] : null;
        $x->statut = (string) ($r['statut'] ?? 'active');
        $x->createdAt = (string) ($r['created_at'] ?? '');
        $x->nbCultures = (int) ($r['nb_cultures'] ?? 0);
        $x->surfaceCultivee = (float) ($r['surface_cultivee'] ?? 0);
        return $x;
    }
}
