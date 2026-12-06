<?php
/**
 * @file signalement.class.php
 * @brief Problème urbain signalé par un citoyen, rangé dans une catégorie (relation 1-N).
 */
/** Problème urbain signalé par un citoyen, rangé dans une catégorie (relation 1-N). */
class Signalement
{
    /** Statuts possibles et leur libellé affiché. */
    public const STATUTS = ['non_traite' => 'Non traité', 'en_cours' => 'En cours', 'resolu' => 'Résolu'];

    /**
     * @param int|null $id identifiant, null tant que le signalement n'est pas enregistré
     * @param string $titre titre court du problème
     * @param string $description description détaillée
     * @param string $latitude latitude décimale, gardée en texte comme MySQL la renvoie (DECIMAL)
     * @param string $longitude longitude décimale, gardée en texte comme MySQL la renvoie (DECIMAL)
     * @param Categorie|null $categorie catégorie du problème
     * @param int|null $utilisateurId citoyen auteur du signalement
     * @param string $statut clé de STATUTS
     * @param int $nbVotes score (somme des votes), tenu à jour par les triggers
     * @param bool $approuve true si la direction l'a approuvé (visible par les visiteurs)
     * @param string $dateCreation date et heure de création
     * @param string|null $dateResolution date et heure de résolution, null tant qu'il n'est pas résolu
     * @param string $auteur prénom et nom de l'auteur, lus avec le signalement pour l'affichage
     */
    public function __construct(
        private ?int $id = null,
        private string $titre = '',
        private string $description = '',
        private string $latitude = '',
        private string $longitude = '',
        private ?Categorie $categorie = null,
        private ?int $utilisateurId = null,
        private string $statut = 'non_traite',
        private int $nbVotes = 0,
        private bool $approuve = false,
        private string $dateCreation = '',
        private ?string $dateResolution = null,
        private string $auteur = '',
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getLatitude(): string { return $this->latitude; }
    public function setLatitude(string $latitude): void { $this->latitude = $latitude; }
    public function getLongitude(): string { return $this->longitude; }
    public function setLongitude(string $longitude): void { $this->longitude = $longitude; }
    public function getCategorie(): ?Categorie { return $this->categorie; }
    public function setCategorie(Categorie $categorie): void { $this->categorie = $categorie; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function getStatut(): string { return $this->statut; }
    public function getNbVotes(): int { return $this->nbVotes; }
    /** @} */
    /** @return bool true si la direction a approuvé le signalement (visible par les visiteurs) */
    public function isApprouve(): bool { return $this->approuve; }
    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function setApprouve(bool $approuve): void { $this->approuve = $approuve; }
    public function getDateCreation(): string { return $this->dateCreation; }
    public function getDateResolution(): ?string { return $this->dateResolution; }
    public function getAuteur(): string { return $this->auteur; }
    /** @} */

    /**
     * @param array|null $u utilisateur connecté (session), null pour un visiteur
     * @return bool true si $u peut voir ce signalement : approuvé, ou le sien, ou agent et direction
     */
    public function estVisiblePar(?array $u): bool
    {
        return $this->approuve || ($u && ($u['role'] !== 'citoyen' || $u['id'] === $this->utilisateurId));
    }

    /**
     * @param array|null $u utilisateur connecté (session), null pour un visiteur
     * @return bool true si $u peut modifier ce signalement, ses photos, ou le supprimer :
     * la direction, ou l'auteur tant qu'il est non traité
     */
    public function estModifiablePar(?array $u): bool
    {
        return $u && ($u['role'] === 'direction'
            || ($u['id'] === $this->utilisateurId && $this->statut === 'non_traite'));
    }
}
