<?php
/**
 * @file vote.class.php
 * @brief Vote d'un citoyen sur un signalement : +1 pour, -1 contre.
 *
 * Relation N-N entre utilisateur et signalement portée par la table vote, avec un seul vote
 * par citoyen et par signalement (clé UNIQUE). Le score signalement.nb_votes est tenu à jour
 * par les triggers de sql/schema.sql.
 */
/** Vote d'un citoyen sur un signalement : +1 pour, -1 contre. */
class Vote
{
    /** Valeurs possibles et leur libellé affiché. */
    public const VALEURS = [1 => 'Pour', -1 => 'Contre'];

    /**
     * @param int|null $id identifiant, null tant que le vote n'est pas enregistré
     * @param int $valeur 1 (pour) ou -1 (contre), clé de VALEURS
     * @param int|null $utilisateurId citoyen qui vote
     * @param int|null $signalementId signalement concerné
     * @param string $dateVote date et heure du vote
     */
    public function __construct(
        private ?int $id = null,
        private int $valeur = 1,
        private ?int $utilisateurId = null,
        private ?int $signalementId = null,
        private string $dateVote = '',
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function getValeur(): int { return $this->valeur; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function getSignalementId(): ?int { return $this->signalementId; }
    public function getDateVote(): string { return $this->dateVote; }
    /** @} */
}
