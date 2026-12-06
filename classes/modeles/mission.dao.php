<?php
/**
 * @file mission.dao.php
 * @brief Accès à la table mission, avec l'équipe et le signalement concernés.
 * Attribuer, annuler ou clôturer une mission change aussi le statut du signalement : les deux écritures,
 * et les lignes d'historique qui les racontent (HistoriqueDao), se font dans une transaction.
 */
/** Accès à la table mission, avec l'équipe et le signalement concernés. */
class MissionDao
{
    /** Début des requêtes de lecture : la mission avec son équipe, le titre et la catégorie du signalement. */
    private const SELECT = 'SELECT m.id, m.statut, m.date_attribution, m.date_cloture, m.signalement_id, m.utilisateur_id,
            e.id AS equipe_id, e.nom AS equipe_nom, s.titre, c.libelle
        FROM mission m
        JOIN equipe e ON e.id = m.equipe_id
        JOIN signalement s ON s.id = m.signalement_id
        JOIN categorie c ON c.id = s.categorie_id';
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Mission[] toutes les missions, de la plus récente à la plus ancienne */
    public function findAll(): array
    {
        $req = $this->pdo->query(self::SELECT . ' ORDER BY m.date_attribution DESC, m.id DESC');
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Mission|null la mission, ou null si l'id n'existe pas */
    public function findById(int $id): ?Mission
    {
        $req = $this->pdo->prepare(self::SELECT . ' WHERE m.id = :id');
        $req->execute(['id' => $id]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** @return Mission|null la mission non clôturée du signalement, ou null s'il n'en a pas */
    public function findActive(int $signalementId): ?Mission
    {
        $req = $this->pdo->prepare(self::SELECT . " WHERE m.signalement_id = :id AND m.statut <> 'cloturee'");
        $req->execute(['id' => $signalementId]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** @return Mission|null la mission du signalement, clôturée ou non (au plus une : voir insert), ou null s'il n'en a pas */
    public function findBySignalement(int $signalementId): ?Mission
    {
        $req = $this->pdo->prepare(self::SELECT . ' WHERE m.signalement_id = :id ORDER BY m.id DESC LIMIT 1');
        $req->execute(['id' => $signalementId]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** @return Mission[] les missions de l'équipe, celles à faire d'abord puis les plus récentes */
    public function findByEquipe(int $equipeId): array
    {
        $req = $this->pdo->prepare(self::SELECT . " WHERE m.equipe_id = :id
            ORDER BY m.statut = 'cloturee', m.date_attribution DESC, m.id DESC");
        $req->execute(['id' => $equipeId]);
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /**
     * Fait passer la mission de $ancien au statut de $m. La clôture la date et passe le signalement « résolu ».
     * @param Mission $m mission portant le nouveau statut
     * @param string $ancien statut lu avant le changement
     * @param int $utilisateurId l'agent qui fait le changement, pour l'historique
     * @return bool false (et rien n'est écrit) si la mission n'est plus au statut $ancien (deux clics, réattribuée, annulée)
     */
    public function changerStatut(Mission $m, string $ancien, int $utilisateurId): bool
    {
        return $this->transaction(function () use ($m, $ancien, $utilisateurId) {
            $req = $this->pdo->prepare("UPDATE mission SET statut = :nouveau,
                date_cloture = IF(:nouveau2 = 'cloturee', NOW(), NULL) WHERE id = :id AND statut = :ancien");
            $req->execute(['nouveau' => $m->getStatut(), 'nouveau2' => $m->getStatut(), 'id' => $m->getId(), 'ancien' => $ancien]);
            if ($req->rowCount() !== 1) {
                return false;
            }
            $this->historiser($m->getSignalementId(), 'mission', $m->getStatut(), $utilisateurId);
            if ($m->getStatut() === 'cloturee') {
                $this->pdo->prepare("UPDATE signalement SET statut = 'resolu', date_resolution = NOW() WHERE id = :id")
                    ->execute(['id' => $m->getSignalementId()]);
                $this->historiser($m->getSignalementId(), 'signalement', 'resolu', $utilisateurId);
            }
            return true;
        });
    }

    /**
     * Enregistre une nouvelle mission et passe le signalement « en cours ».
     * @return bool false (et rien n'est écrit) si le signalement n'est plus « non traité » entre-temps
     */
    public function insert(Mission $m): bool
    {
        return $this->transaction(function () use ($m) {
            // la condition sur le statut empêche deux missions pour un même signalement (double clic, deux onglets)
            $req = $this->pdo->prepare("UPDATE signalement SET statut = 'en_cours' WHERE id = :id AND statut = 'non_traite'");
            $req->execute(['id' => $m->getSignalementId()]);
            if ($req->rowCount() !== 1) {
                return false;
            }
            $this->pdo->prepare('INSERT INTO mission (signalement_id, equipe_id, utilisateur_id) VALUES (:sid, :eid, :uid)')
                ->execute(['sid' => $m->getSignalementId(), 'eid' => $m->getEquipe()->getId(), 'uid' => $m->getUtilisateurId()]);
            $m->setId((int) $this->pdo->lastInsertId());
            $this->historiser($m->getSignalementId(), 'mission', 'attribuee', $m->getUtilisateurId());
            $this->historiser($m->getSignalementId(), 'signalement', 'en_cours', $m->getUtilisateurId());
            return true;
        });
    }

    /** Réattribue la mission à l'équipe de $m : elle repart à « attribuée », datée de maintenant. */
    public function update(Mission $m): void
    {
        $this->transaction(function () use ($m) {
            $req = $this->pdo->prepare("UPDATE mission SET equipe_id = :eid, utilisateur_id = :uid, statut = 'attribuee',
                date_attribution = NOW() WHERE id = :id AND statut <> 'cloturee'");
            $req->execute(['eid' => $m->getEquipe()->getId(), 'uid' => $m->getUtilisateurId(), 'id' => $m->getId()]);
            if ($req->rowCount() !== 1) {
                return false; // clôturée entre-temps : rien ne change
            }
            $this->historiser($m->getSignalementId(), 'mission', 'attribuee', $m->getUtilisateurId());
            return true;
        });
    }

    /**
     * Annule la mission (la supprime) et remet son signalement « non traité ».
     * @param Mission $m mission à annuler
     * @param int $utilisateurId le membre de la direction qui annule, pour l'historique
     * @return bool false (et rien n'est écrit) si la mission est clôturée ou n'existe plus
     */
    public function delete(Mission $m, int $utilisateurId): bool
    {
        return $this->transaction(function () use ($m, $utilisateurId) {
            $req = $this->pdo->prepare("DELETE FROM mission WHERE id = :id AND statut <> 'cloturee'");
            $req->execute(['id' => $m->getId()]);
            if ($req->rowCount() !== 1) {
                return false;
            }
            $this->pdo->prepare("UPDATE signalement SET statut = 'non_traite' WHERE id = :id")->execute(['id' => $m->getSignalementId()]);
            $this->historiser($m->getSignalementId(), 'signalement', 'non_traite', $utilisateurId);
            return true;
        });
    }

    /** Ajoute une ligne d'historique, sur la connexion de la transaction en cours. */
    private function historiser(int $signalementId, string $objet, string $statut, int $utilisateurId): void
    {
        (new HistoriqueDao($this->pdo))->insert(new Historique(null, $signalementId, $objet, $statut, $utilisateurId));
    }

    /**
     * Exécute $f dans une transaction : tout est écrit si $f renvoie true, rien sinon ou si une requête échoue.
     * @return bool ce que renvoie $f
     */
    private function transaction(callable $f): bool
    {
        $this->pdo->beginTransaction();
        try {
            $ok = $f();
            $ok ? $this->pdo->commit() : $this->pdo->rollBack();
            return $ok;
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    /** Transforme une ligne (mission + équipe + signalement) en objet Mission. */
    private function hydrate(array $l): Mission
    {
        return new Mission((int) $l['id'], (int) $l['signalement_id'], new Equipe((int) $l['equipe_id'], $l['equipe_nom']),
            (int) $l['utilisateur_id'], $l['statut'], $l['date_attribution'], $l['date_cloture'], $l['titre'], $l['libelle']);
    }
}
