<?php
/**
 * @file mission.class.php
 * @brief Mission : un signalement confié par la direction à une équipe compétente.
 */
/** Mission : un signalement confié par la direction à une équipe compétente. */
class Mission
{
    /** Statuts possibles et leur libellé affiché. */
    public const STATUTS = ['attribuee' => 'Attribuée', 'en_cours' => 'En cours', 'cloturee' => 'Clôturée'];
    /** Seules transitions permises aux agents : statut actuel => statut suivant (pas de retour en arrière). */
    public const SUIVANT = ['attribuee' => 'en_cours', 'en_cours' => 'cloturee'];

    /**
     * @param int|null $id identifiant, null tant que la mission n'est pas enregistrée
     * @param int|null $signalementId signalement confié
     * @param Equipe|null $equipe équipe chargée de la mission (id et nom seulement)
     * @param int|null $utilisateurId membre de la direction qui a attribué la mission
     * @param string $statut clé de STATUTS
     * @param string $dateAttribution date et heure de l'attribution
     * @param string|null $dateCloture date et heure de la clôture, null tant qu'elle n'est pas clôturée
     * @param string $titreSignalement titre du signalement, lu avec la mission pour l'affichage
     * @param string $categorie libellé de la catégorie du signalement, lu pour l'affichage
     */
    public function __construct(
        private ?int $id = null,
        private ?int $signalementId = null,
        private ?Equipe $equipe = null,
        private ?int $utilisateurId = null,
        private string $statut = 'attribuee',
        private string $dateAttribution = '',
        private ?string $dateCloture = null,
        private string $titreSignalement = '',
        private string $categorie = '',
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getSignalementId(): ?int { return $this->signalementId; }
    public function getEquipe(): ?Equipe { return $this->equipe; }
    public function setEquipe(Equipe $equipe): void { $this->equipe = $equipe; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function setUtilisateurId(int $utilisateurId): void { $this->utilisateurId = $utilisateurId; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getDateAttribution(): string { return $this->dateAttribution; }
    public function getDateCloture(): ?string { return $this->dateCloture; }
    public function getTitreSignalement(): string { return $this->titreSignalement; }
    public function getCategorie(): string { return $this->categorie; }
    /** @} */

    /** @return bool true tant que la mission n'est pas clôturée : la direction peut la réattribuer ou l'annuler */
    public function estActive(): bool
    {
        return $this->statut !== 'cloturee';
    }

    /** @return string|null le statut où l'équipe peut faire passer la mission, null si elle est clôturée */
    public function statutSuivant(): ?string
    {
        return self::SUIVANT[$this->statut] ?? null;
    }
}
