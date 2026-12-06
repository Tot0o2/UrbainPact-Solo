<?php
/**
 * @file vote.dao.php
 * @brief Accès à la table vote. Les triggers de la base recalculent signalement.nb_votes à chaque écriture.
 */
/** Accès à la table vote. Les triggers de la base recalculent signalement.nb_votes à chaque écriture. */
class VoteDao
{
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Vote|null le vote de cet utilisateur sur ce signalement, ou null s'il n'a pas voté */
    public function find(int $utilisateurId, int $signalementId): ?Vote
    {
        $req = $this->pdo->prepare('SELECT id, valeur, utilisateur_id, signalement_id, date_vote FROM vote
            WHERE utilisateur_id = :uid AND signalement_id = :sid');
        $req->execute(['uid' => $utilisateurId, 'sid' => $signalementId]);
        $l = $req->fetch();
        return $l ? new Vote((int) $l['id'], (int) $l['valeur'], (int) $l['utilisateur_id'], (int) $l['signalement_id'], $l['date_vote']) : null;
    }

    /** Enregistre le vote, ou remplace la valeur du vote existant (clé UNIQUE utilisateur + signalement). */
    public function enregistrer(Vote $v): void
    {
        // VALUES(valeur) plutôt que l'alias « AS new » de MySQL 8, que MariaDB (XAMPP) ne connaît pas
        $req = $this->pdo->prepare('INSERT INTO vote (valeur, utilisateur_id, signalement_id) VALUES (:valeur, :uid, :sid)
            ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), date_vote = CURRENT_TIMESTAMP');
        $req->execute(['valeur' => $v->getValeur(), 'uid' => $v->getUtilisateurId(), 'sid' => $v->getSignalementId()]);
    }

    /** Retire le vote de cet utilisateur sur ce signalement. */
    public function delete(int $utilisateurId, int $signalementId): void
    {
        $this->pdo->prepare('DELETE FROM vote WHERE utilisateur_id = :uid AND signalement_id = :sid')
            ->execute(['uid' => $utilisateurId, 'sid' => $signalementId]);
    }
}
