<?php
/**
 * models/UserModel.php
 * Entité Utilisateur : attributs privés, getters/setters, fromArray(). AUCUN SQL (workshop 3.1).
 */
class UserModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'agriculteur';
    private string $statut = 'actif';
    private string $nom = '';
    private string $prenom = '';
    private string $telephone = '';
    private string $gouvernorat = '';
    private string $langue = 'fr';
    private string $createdAt = '';
    private string $lastLoginAt = '';

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getRole(): string { return $this->role; }
    public function getStatut(): string { return $this->statut; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getTelephone(): string { return $this->telephone; }
    public function getGouvernorat(): string { return $this->gouvernorat; }
    public function getLangue(): string { return $this->langue; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getLastLoginAt(): string { return $this->lastLoginAt; }
    public function getFullName(): string
    {
        $n = trim($this->prenom . ' ' . $this->nom);
        return $n !== '' ? $n : $this->username;
    }
    public function isActive(): bool { return $this->statut === 'actif'; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUsername(string $v): void { $this->username = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setPassword(string $v): void { $this->password = $v; }
    public function setRole(string $v): void { $this->role = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setTelephone(string $v): void { $this->telephone = $v; }
    public function setGouvernorat(string $v): void { $this->gouvernorat = $v; }
    public function setLangue(string $v): void { $this->langue = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function setLastLoginAt(string $v): void { $this->lastLoginAt = $v; }

    public static function fromArray(array $row): self
    {
        $u = new self();
        $u->setId((int) ($row['id'] ?? 0));
        $u->setUsername((string) ($row['username'] ?? ''));
        $u->setEmail((string) ($row['email'] ?? ''));
        $u->setPassword((string) ($row['password'] ?? ''));
        $u->setRole((string) ($row['role'] ?? 'agriculteur'));
        $u->setStatut((string) ($row['statut'] ?? 'actif'));
        $u->setNom((string) ($row['nom'] ?? ''));
        $u->setPrenom((string) ($row['prenom'] ?? ''));
        $u->setTelephone((string) ($row['telephone'] ?? ''));
        $u->setGouvernorat((string) ($row['gouvernorat'] ?? ''));
        $u->setLangue((string) ($row['langue'] ?? 'fr'));
        $u->setCreatedAt((string) ($row['created_at'] ?? ''));
        $u->setLastLoginAt((string) ($row['last_login_at'] ?? ''));
        return $u;
    }
}
