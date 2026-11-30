<?php

class ConseilModel
{
    public const TYPES = [
        'traitement' => 'Traitement', 'prevention' => 'Prévention', 'irrigation' => 'Irrigation',
        'fertilisation' => 'Fertilisation', 'autre' => 'Autre',
    ];

    private int $idConseil = 0;
    private string $contenu = '';
    private string $dateConseil = '';
    private string $typeConseil = 'autre';
    private int $idObservation = 0;
    private int $idUtilisateur = 0;

    // Champs issus des jointures (affichage)
    private string $auteurNom = '';
    private string $symptomes = '';
    private string $dateObservation = '';
    private string $statutObservation = '';
    private string $cultureNom = '';
    private string $parcelleNom = '';

    public function getIdConseil(): int { return $this->idConseil; }
    public function getContenu(): string { return $this->contenu; }
    public function getDateConseil(): string { return $this->dateConseil; }
    public function getTypeConseil(): string { return $this->typeConseil; }
    public function getIdObservation(): int { return $this->idObservation; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getSymptomes(): string { return $this->symptomes; }
    public function getDateObservation(): string { return $this->dateObservation; }
    public function getStatutObservation(): string { return $this->statutObservation; }
    public function getCultureNom(): string { return $this->cultureNom; }
    public function getParcelleNom(): string { return $this->parcelleNom; }

    public function setIdConseil(int $v): void { $this->idConseil = $v; }
    public function setContenu(string $v): void { $this->contenu = $v; }
    public function setDateConseil(string $v): void { $this->dateConseil = $v; }
    public function setTypeConseil(string $v): void { $this->typeConseil = $v; }
    public function setIdObservation(int $v): void { $this->idObservation = $v; }
    public function setIdUtilisateur(int $v): void { $this->idUtilisateur = $v; }
    public function setAuteurNom(string $v): void { $this->auteurNom = $v; }
    public function setSymptomes(string $v): void { $this->symptomes = $v; }
    public function setDateObservation(string $v): void { $this->dateObservation = $v; }
    public function setStatutObservation(string $v): void { $this->statutObservation = $v; }
    public function setCultureNom(string $v): void { $this->cultureNom = $v; }
    public function setParcelleNom(string $v): void { $this->parcelleNom = $v; }

    public function getTypeLibelle(): string { return self::TYPES[$this->typeConseil] ?? $this->typeConseil; }

    /** Règle métier : un auteur ne gère que ses conseils, sauf l'administrateur. */
    public function gerablePar(int $idUtilisateur, bool $estAdministrateur): bool
    {
        return $estAdministrateur || $this->idUtilisateur === $idUtilisateur;
    }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setIdConseil((int) ($row['idConseil'] ?? 0));
        $c->setContenu((string) ($row['contenu'] ?? ''));
        $c->setDateConseil((string) ($row['dateConseil'] ?? ''));
        $c->setTypeConseil((string) ($row['typeConseil'] ?? 'autre'));
        $c->setIdObservation((int) ($row['idObservation'] ?? 0));
        $c->setIdUtilisateur((int) ($row['idUtilisateur'] ?? 0));
        $c->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        $c->setSymptomes((string) ($row['symptomes'] ?? ''));
        $c->setDateObservation((string) ($row['dateObservation'] ?? ''));
        $c->setStatutObservation((string) ($row['statut_observation'] ?? ''));
        $c->setCultureNom((string) ($row['culture_nom'] ?? ''));
        $c->setParcelleNom((string) ($row['parcelle_nom'] ?? ''));
        return $c;
    }
}
