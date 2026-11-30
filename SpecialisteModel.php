<?php
/**
 * models/SpecialisteModel.php
 * Profil professionnel d'un spécialiste (table specialiste_profils + identité de users). AUCUN SQL.
 */
class SpecialisteModel
{
    private int $userId = 0;
    private string $nomComplet = '';
    private string $email = '';
    private string $telephone = '';
    private string $specialite = '';
    private int $anneesExperience = 0;
    private string $zoneGouvernorat = '';
    private string $bio = '';
    private bool $disponible = true;

    public function getUserId(): int { return $this->userId; }
    public function getNomComplet(): string { return $this->nomComplet; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getSpecialite(): string { return $this->specialite; }
    public function getAnneesExperience(): int { return $this->anneesExperience; }
    public function getZoneGouvernorat(): string { return $this->zoneGouvernorat; }
    public function getBio(): string { return $this->bio; }
    public function isDisponible(): bool { return $this->disponible; }

    public function setUserId(int $v): void { $this->userId = $v; }
    public function setNomComplet(string $v): void { $this->nomComplet = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setTelephone(string $v): void { $this->telephone = $v; }
    public function setSpecialite(string $v): void { $this->specialite = $v; }
    public function setAnneesExperience(int $v): void { $this->anneesExperience = $v; }
    public function setZoneGouvernorat(string $v): void { $this->zoneGouvernorat = $v; }
    public function setBio(string $v): void { $this->bio = $v; }
    public function setDisponible(bool $v): void { $this->disponible = $v; }

    public static function fromArray(array $row): self
    {
        $s = new self();
        $s->setUserId((int) ($row['user_id'] ?? 0));
        $full = trim(((string) ($row['prenom'] ?? '')) . ' ' . ((string) ($row['nom'] ?? '')));
        $s->setNomComplet($full !== '' ? $full : (string) ($row['username'] ?? ''));
        $s->setEmail((string) ($row['email'] ?? ''));
        $s->setTelephone((string) ($row['telephone'] ?? ''));
        $s->setSpecialite((string) ($row['specialite'] ?? ''));
        $s->setAnneesExperience((int) ($row['annees_experience'] ?? 0));
        $s->setZoneGouvernorat((string) ($row['zone_gouvernorat'] ?? ''));
        $s->setBio((string) ($row['bio'] ?? ''));
        $s->setDisponible((bool) ($row['disponible'] ?? 1));
        return $s;
    }
}
