<?php
/**
 * @file historique.dao.php
 * @brief Accès à la table historique. Les lignes sont écrites par MissionDao, dans la même transaction
 * que le changement de statut qu'elles racontent : pas de changement sans sa ligne, ni l'inverse.
 */
/** Accès à la table historique. Les lignes sont écrites par MissionDao, dans la même transaction */
class HistoriqueDao
{
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd (la même que la transaction en cours) */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Historique[] les changements de statut du signalement et de sa mission, du plus ancien au plus récent */
    public function findBySignalement(int $signalementId): array
    {
        $req = $this->pdo->prepare("SELECT h.id, h.signalement_id, h.objet, h.statut, h.utilisateur_id, h.date_changement,
                CONCAT(u.prenom, ' ', u.nom) AS auteur
            FROM historique h JOIN utilisateur u ON u.id = h.utilisateur_id
            WHERE h.signalement_id = :id ORDER BY h.date_changement, h.id");
        $req->execute(['id' => $signalementId]);
        return array_map(fn($l) => new Historique((int) $l['id'], (int) $l['signalement_id'], $l['objet'], $l['statut'],
            (int) $l['utilisateur_id'], $l['date_changement'], $l['auteur']), $req->fetchAll());
    }

    /** Enregistre un changement de statut, daté de maintenant. */
    public function insert(Historique $h): void
    {
        $this->pdo->prepare('INSERT INTO historique (signalement_id, objet, statut, utilisateur_id) VALUES (:sid, :objet, :statut, :uid)')
            ->execute(['sid' => $h->getSignalementId(), 'objet' => $h->getObjet(), 'statut' => $h->getStatut(), 'uid' => $h->getUtilisateurId()]);
    }
}
