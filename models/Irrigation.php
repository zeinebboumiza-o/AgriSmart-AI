<?php
/** Module M2 : irrigation réalisée ou planifiée sur une parcelle (table `irrigations`). */
class Irrigation
{
    public const METHODES = ['goutte_a_goutte' => 'Goutte-à-goutte', 'aspersion' => 'Aspersion', 'gravitaire' => 'Gravitaire', 'manuel' => 'Manuel'];
    public const TYPES = ['realisee' => 'Réalisée', 'planifiee' => 'Planifiée'];

    private int $id = 0;
    private int $parcelleId = 0;
    private string $parcelleNom = '';
    private ?int $parcelleCultureId = null;
    private string $cultureNom = '';
    private string $dateIrrigation = '';
    private float $volumeM3 = 0.0;
    private ?int $dureeMin = null;
    private string $methode = 'goutte_a_goutte';
    private float $coutDt = 0.0;
    private string $type = 'realisee';
    private string $notes = '';

    public function getId(): int { return $this->id; }
    public function getParcelleId(): int { return $this->parcelleId; }
    public function getParcelleNom(): string { return $this->parcelleNom; }
    public function getParcelleCultureId(): ?int { return $this->parcelleCultureId; }
    public function getCultureNom(): string { return $this->cultureNom; }
    public function getDateIrrigation(): string { return $this->dateIrrigation; }
    public function getVolumeM3(): float { return $this->volumeM3; }
    public function getDureeMin(): ?int { return $this->dureeMin; }
    public function getMethode(): string { return $this->methode; }
    public function getMethodeLabel(): string { return self::METHODES[$this->methode] ?? $this->methode; }
    public function getCoutDt(): float { return $this->coutDt; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getNotes(): string { return $this->notes; }

    public static function fromArray(array $r): self
    {
        $x = new self();
        $x->id = (int) ($r['id'] ?? 0);
        $x->parcelleId = (int) ($r['parcelle_id'] ?? 0);
        $x->parcelleNom = (string) ($r['parcelle_nom'] ?? '');
        $x->parcelleCultureId = isset($r['parcelle_culture_id']) ? (int) $r['parcelle_culture_id'] : null;
        $x->cultureNom = (string) ($r['culture_nom'] ?? '');
        $x->dateIrrigation = (string) ($r['date_irrigation'] ?? '');
        $x->volumeM3 = (float) ($r['volume_m3'] ?? 0);
        $x->dureeMin = isset($r['duree_min']) ? (int) $r['duree_min'] : null;
        $x->methode = (string) ($r['methode'] ?? 'goutte_a_goutte');
        $x->coutDt = (float) ($r['cout_dt'] ?? 0);
        $x->type = (string) ($r['type'] ?? 'realisee');
        $x->notes = (string) ($r['notes'] ?? '');
        return $x;
    }
}
