<?php
/** Module M2 : jointure Parcelle ↔ Culture (table `parcelle_cultures`) : une culture installée sur une parcelle. */
class ParcelleCulture
{
    public const STADES = ['installation' => 'Installation', 'croissance' => 'Croissance', 'floraison' => 'Floraison', 'maturation' => 'Maturation', 'recolte' => 'Récolte'];
    public const STATUTS = ['en_cours' => 'En cours', 'recoltee' => 'Récoltée', 'abandonnee' => 'Abandonnée'];

    private int $id = 0;
    private int $parcelleId = 0;
    private int $cultureId = 0;
    private string $cultureNom = '';
    private float $besoinEauHa = 0.0;
    private float $surfaceHa = 0.0;
    private string $dateSemis = '';
    private ?string $dateRecoltePrevue = null;
    private string $stade = 'installation';
    private string $statut = 'en_cours';

    public function getId(): int { return $this->id; }
    public function getParcelleId(): int { return $this->parcelleId; }
    public function getCultureId(): int { return $this->cultureId; }
    public function getCultureNom(): string { return $this->cultureNom; }
    public function getBesoinEauHa(): float { return $this->besoinEauHa; }
    public function getBesoinEauTotal(): float { return $this->besoinEauHa * $this->surfaceHa; }
    public function getSurfaceHa(): float { return $this->surfaceHa; }
    public function getDateSemis(): string { return $this->dateSemis; }
    public function getDateRecoltePrevue(): ?string { return $this->dateRecoltePrevue; }
    public function getStade(): string { return $this->stade; }
    public function getStadeLabel(): string { return self::STADES[$this->stade] ?? $this->stade; }
    public function getStatut(): string { return $this->statut; }
    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    public static function fromArray(array $r): self
    {
        $x = new self();
        $x->id = (int) ($r['id'] ?? 0);
        $x->parcelleId = (int) ($r['parcelle_id'] ?? 0);
        $x->cultureId = (int) ($r['culture_id'] ?? 0);
        $x->cultureNom = (string) ($r['culture_nom'] ?? '');
        $x->besoinEauHa = (float) ($r['besoin_eau_m3_ha_saison'] ?? 0);
        $x->surfaceHa = (float) ($r['surface_ha'] ?? 0);
        $x->dateSemis = (string) ($r['date_semis'] ?? '');
        $x->dateRecoltePrevue = $r['date_recolte_prevue'] ?? null;
        $x->stade = (string) ($r['stade'] ?? 'installation');
        $x->statut = (string) ($r['statut'] ?? 'en_cours');
        return $x;
    }
}
