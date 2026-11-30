<?php
/**
 * models/ObservationModel.php
 * Entité Observation : attributs privés, getters/setters, fromArray(). AUCUN SQL.
 * Les règles métiers qui ne dépendent que de l'objet sont ici (méthodes « peut... »).
 */
class ObservationModel
{
    public const STATUTS = ['en_attente' => 'En attente', 'conseillee' => 'Conseillée', 'cloturee' => 'Clôturée'];

    private int $idObservation = 0;
    private string $dateObservation = '';
    private string $description = '';
    private ?string $photo = null;
    private string $symptomes = '';
    private string $statut = 'en_attente';
    private int $idParcelleCulture = 0;
    private int $idUtilisateur = 0;

    // Champs issus des jointures (affichage)
    private string $cultureNom = '';
    private string $parcelleNom = '';
    private string $exploitationNom = '';
    private string $auteurNom = '';
    private string $dateSemis = '';
    private int $proprietaireId = 0;
    private int $nbConseils = 0;

    public function getIdObservation(): int { return $this->idObservation; }
    public function getDateObservation(): string { return $this->dateObservation; }
    public function getDescription(): string { return $this->description; }
    public function getPhoto(): ?string { return $this->photo; }
    public function getSymptomes(): string { return $this->symptomes; }
    public function getStatut(): string { return $this->statut; }
    public function getIdParcelleCulture(): int { return $this->idParcelleCulture; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getCultureNom(): string { return $this->cultureNom; }
    public function getParcelleNom(): string { return $this->parcelleNom; }
    public function getExploitationNom(): string { return $this->exploitationNom; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getDateSemis(): string { return $this->dateSemis; }
    public function getProprietaireId(): int { return $this->proprietaireId; }
    public function getNbConseils(): int { return $this->nbConseils; }

    public function setIdObservation(int $v): void { $this->idObservation = $v; }
    public function setDateObservation(string $v): void { $this->dateObservation = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setPhoto(?string $v): void { $this->photo = $v; }
    public function setSymptomes(string $v): void { $this->symptomes = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setIdParcelleCulture(int $v): void { $this->idParcelleCulture = $v; }
    public function setIdUtilisateur(int $v): void { $this->idUtilisateur = $v; }
    public function setCultureNom(string $v): void { $this->cultureNom = $v; }
    public function setParcelleNom(string $v): void { $this->parcelleNom = $v; }
    public function setExploitationNom(string $v): void { $this->exploitationNom = $v; }
    public function setAuteurNom(string $v): void { $this->auteurNom = $v; }
    public function setDateSemis(string $v): void { $this->dateSemis = $v; }
    public function setProprietaireId(int $v): void { $this->proprietaireId = $v; }
    public function setNbConseils(int $v): void { $this->nbConseils = $v; }

    // ------------------------------------------------------------ Règles métiers
    public function getStatutLibelle(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    /** L'agriculteur ne modifie / supprime son observation que tant qu'aucun conseil n'a été donné. */
    public function modifiableParAgriculteur(): bool { return $this->statut === 'en_attente'; }

    /** Une observation clôturée n'accepte plus aucune action sur ses conseils. */
    public function accepteConseils(): bool { return $this->statut !== 'cloturee'; }

    /** Clôture possible uniquement après au moins un conseil. */
    public function peutEtreCloturee(): bool { return $this->statut === 'conseillee'; }

    /** Date au format AAAA-MM-JJ et existant réellement dans le calendrier. */
    public static function dateExiste(string $date): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->setIdObservation((int) ($row['idObservation'] ?? 0));
        $o->setDateObservation((string) ($row['dateObservation'] ?? ''));
        $o->setDescription((string) ($row['description'] ?? ''));
        $o->setPhoto(!empty($row['photo']) ? (string) $row['photo'] : null);
        $o->setSymptomes((string) ($row['symptomes'] ?? ''));
        $o->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $o->setIdParcelleCulture((int) ($row['idParcelleCulture'] ?? 0));
        $o->setIdUtilisateur((int) ($row['idUtilisateur'] ?? 0));
        $o->setCultureNom((string) ($row['culture_nom'] ?? ''));
        $o->setParcelleNom((string) ($row['parcelle_nom'] ?? ''));
        $o->setExploitationNom((string) ($row['exploitation_nom'] ?? ''));
        $o->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        $o->setDateSemis((string) ($row['date_semis'] ?? ''));
        $o->setProprietaireId((int) ($row['proprietaire_id'] ?? 0));
        $o->setNbConseils((int) ($row['nb_conseils'] ?? 0));
        return $o;
    }
}
