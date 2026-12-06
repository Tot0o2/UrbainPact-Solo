<?php
/**
 * @file historique.class.php
 * @brief Ligne d'historique : un changement de statut d'un signalement ou de sa mission, daté, avec son auteur.
 */
/** Ligne d'historique : un changement de statut d'un signalement ou de sa mission, daté, avec son auteur. */
class Historique
{
    /** Ce dont le statut a changé, et son libellé affiché. */
    public const OBJETS = ['signalement' => 'Signalement', 'mission' => 'Mission'];

    /**
     * @param int|null $id identifiant de la ligne
     * @param int|null $signalementId signalement concerné
     * @param string $objet 'signalement' ou 'mission' (clé de OBJETS)
     * @param string $statut nouveau statut, clé de Signalement::STATUTS ou de Mission::STATUTS selon $objet
     * @param int|null $utilisateurId qui a fait le changement (direction ou agent)
     * @param string $dateChangement date et heure du changement
     * @param string $auteur prénom et nom de cet utilisateur, lus avec la ligne pour l'affichage
     */
    public function __construct(
        private ?int $id = null,
        private ?int $signalementId = null,
        private string $objet = 'signalement',
        private string $statut = '',
        private ?int $utilisateurId = null,
        private string $dateChangement = '',
        private string $auteur = '',
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function getSignalementId(): ?int { return $this->signalementId; }
    public function getObjet(): string { return $this->objet; }
    public function getStatut(): string { return $this->statut; }
    public function getUtilisateurId(): ?int { return $this->utilisateurId; }
    public function getDateChangement(): string { return $this->dateChangement; }
    public function getAuteur(): string { return $this->auteur; }
    /** @} */

    /** @return string par exemple « Mission : En cours » */
    public function getLibelle(): string
    {
        $statuts = $this->objet === 'mission' ? Mission::STATUTS : Signalement::STATUTS;
        return self::OBJETS[$this->objet] . ' : ' . $statuts[$this->statut];
    }
}
