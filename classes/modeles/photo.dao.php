<?php
/**
 * @file photo.dao.php
 * @brief Accès à la table photo. Les fichiers eux-mêmes sont gérés par ControllerPhoto.
 */
/** Accès à la table photo. Les fichiers eux-mêmes sont gérés par ControllerPhoto. */
class PhotoDao
{
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Photo[] les photos du signalement, de la plus ancienne à la plus récente */
    public function findBySignalement(int $signalementId): array
    {
        $req = $this->pdo->prepare('SELECT id, chemin, date_ajout, signalement_id FROM photo WHERE signalement_id = :sid ORDER BY id');
        $req->execute(['sid' => $signalementId]);
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Photo|null la photo, ou null si l'id n'existe pas */
    public function findById(int $id): ?Photo
    {
        $req = $this->pdo->prepare('SELECT id, chemin, date_ajout, signalement_id FROM photo WHERE id = :id');
        $req->execute(['id' => $id]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** Enregistre la photo et lui donne son id. */
    public function insert(Photo $p): void
    {
        $req = $this->pdo->prepare('INSERT INTO photo (chemin, signalement_id) VALUES (:chemin, :sid)');
        $req->execute(['chemin' => $p->getChemin(), 'sid' => $p->getSignalementId()]);
        $p->setId((int) $this->pdo->lastInsertId());
    }

    /** Supprime la ligne de la photo (pas le fichier). */
    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM photo WHERE id = :id')->execute(['id' => $id]);
    }

    /** Transforme une ligne de la table en objet Photo. */
    private function hydrate(array $l): Photo
    {
        return new Photo((int) $l['id'], $l['chemin'], $l['date_ajout'], (int) $l['signalement_id']);
    }
}
