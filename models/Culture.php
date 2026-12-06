<?php
/** Module M2 : catalogue des cultures (table `cultures`), géré par l'administrateur. */
class Culture
{
    public const CATEGORIES = ['arboriculture' => 'Arboriculture', 'cereale' => 'Céréale', 'maraichage' => 'Maraîchage', 'legumineuse' => 'Légumineuse', 'fourrage' => 'Fourrage', 'autre' => 'Autre'];

    private int $id = 0;
    private string $nom = '';
    private string $categorie = 'autre';
    private int $cycleJours = 120;
    private float $besoinEau = 0.0;
    private ?float $kcMoyen = null;
    private float $besoinEngrais = 0.0;
    private bool $actif = true;
    private string $statutValeur = 'hypothese_demo';
    private int $nbParcelles = 0;

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getCategorie(): string { return $this->categorie; }
    public function getCategorieLabel(): string { return self::CATEGORIES[$this->categorie] ?? $this->categorie; }
    public function getCycleJours(): int { return $this->cycleJours; }
    public function getBesoinEau(): float { return $this->besoinEau; }
    public function getKcMoyen(): ?float { return $this->kcMoyen; }
    public function getBesoinEngrais(): float { return $this->besoinEngrais; }
    public function isActif(): bool { return $this->actif; }
    public function getStatutValeur(): string { return $this->statutValeur; }
    public function getNbParcelles(): int { return $this->nbParcelles; }

    public static function fromArray(array $r): self
    {
        $x = new self();
        $x->id = (int) ($r['id'] ?? 0);
        $x->nom = (string) ($r['nom'] ?? '');
        $x->categorie = (string) ($r['categorie'] ?? 'autre');
        $x->cycleJours = (int) ($r['cycle_jours'] ?? 120);
        $x->besoinEau = (float) ($r['besoin_eau_m3_ha_saison'] ?? 0);
        $x->kcMoyen = isset($r['kc_moyen']) ? (float) $r['kc_moyen'] : null;
        $x->besoinEngrais = (float) ($r['besoin_engrais_dt_ha'] ?? 0);
        $x->actif = (int) ($r['actif'] ?? 1) === 1;
        $x->statutValeur = (string) ($r['statut_valeur'] ?? 'hypothese_demo');
        $x->nbParcelles = (int) ($r['nb_parcelles'] ?? 0);
        return $x;
    }
}
