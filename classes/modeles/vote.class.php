<?php
/**
 * @file vote.class.php
 * @brief Vote d'un citoyen sur un signalement : +1 pour, -1 contre.
 *
 * Relation N-N entre utilisateur et signalement portée par la table vote, avec un seul vote
 * par citoyen et par signalement (clé UNIQUE). Le score signalement.nb_votes est tenu à jour
 * par les triggers de sql/schema.sql.
 */
class Vote
{
    /** Valeurs possibles et leur libellé affiché. */
    public const VALEURS = [1 => 'Pour', -1 => 'Contre'];

    public function __construct(
        private ?int $id = null,
        private int $valeur = 1,
        private ?int $utilisateurId = null,
        private ?int $signalementId = null,
        private string $dateVote = '',
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getValeur(): int { return $this->valeur; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function getSignalementId(): ?int { return $this->signalementId; }
    public function getDateVote(): string { return $this->dateVote; }
}
