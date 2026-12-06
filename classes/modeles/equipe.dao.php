<?php
/**
 * @file equipe.dao.php
 * @brief Accès aux tables equipe, competence (catégories de l'équipe) et agent (membres de l'équipe).
 * Chaque écriture touche plusieurs tables : elle se fait dans une transaction.
 */
/** Accès aux tables equipe, competence (catégories de l'équipe) et agent (membres de l'équipe). */
class EquipeDao
{
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Equipe[] toutes les équipes par nom, avec leurs compétences et leurs agents */
    public function findAll(): array
    {
        return $this->charger('');
    }

    /** @return Equipe|null l'équipe avec ses compétences et ses agents, ou null si l'id n'existe pas */
    public function findById(int $id): ?Equipe
    {
        return $this->charger('WHERE e.id = :id', ['id' => $id])[0] ?? null;
    }

    /** @return Equipe[] les équipes qui ont la compétence $categorieId, c'est-à-dire qui peuvent traiter cette catégorie */
    public function findByCompetence(int $categorieId): array
    {
        return $this->charger('WHERE e.id IN (SELECT equipe_id FROM competence WHERE categorie_id = :cat)', ['cat' => $categorieId]);
    }

    /** @return bool true si une autre équipe que $saufId porte déjà ce nom (colonne UNIQUE) */
    public function nomPris(string $nom, ?int $saufId = null): bool
    {
        $req = $this->pdo->prepare('SELECT 1 FROM equipe WHERE nom = :nom AND id <> :id');
        $req->execute(['nom' => $nom, 'id' => $saufId ?? 0]);
        return (bool) $req->fetchColumn();
    }

    /** @return array nom de l'équipe de chaque agent, indexé par l'id de l'agent */
    public function equipesDesAgents(): array
    {
        return $this->pdo->query('SELECT a.utilisateur_id, e.nom FROM agent a JOIN equipe e ON e.id = a.equipe_id')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @return int|null l'id de l'équipe de l'agent, ou null s'il n'est dans aucune équipe */
    public function findIdByAgent(int $agentId): ?int
    {
        $req = $this->pdo->prepare('SELECT equipe_id FROM agent WHERE utilisateur_id = :id');
        $req->execute(['id' => $agentId]);
        $id = $req->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Enregistre une nouvelle équipe, ses compétences et ses agents, et lui donne son id. */
    public function insert(Equipe $e): void
    {
        $this->transaction(function () use ($e) {
            $this->pdo->prepare('INSERT INTO equipe (nom, service) VALUES (:nom, :service)')
                ->execute(['nom' => $e->getNom(), 'service' => $e->getService()]);
            $e->setId((int) $this->pdo->lastInsertId());
            $this->ecrireLiens($e);
        });
    }

    /** Met à jour l'équipe et remplace ses compétences et ses agents par ceux de $e. */
    public function update(Equipe $e): void
    {
        $this->transaction(function () use ($e) {
            $this->pdo->prepare('UPDATE equipe SET nom = :nom, service = :service WHERE id = :id')
                ->execute(['nom' => $e->getNom(), 'service' => $e->getService(), 'id' => $e->getId()]);
            $this->ecrireLiens($e);
        });
    }

    /**
     * Supprime l'équipe ; ses agents restent inscrits, sans équipe, et ses compétences partent en cascade.
     * @return bool false (et rien n'est supprimé) si des missions lui sont attribuées
     */
    public function delete(int $id): bool
    {
        try {
            $this->transaction(function () use ($id) {
                $this->pdo->prepare('DELETE FROM agent WHERE equipe_id = :id')->execute(['id' => $id]);
                $this->pdo->prepare('DELETE FROM equipe WHERE id = :id')->execute(['id' => $id]);
            });
            return true;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { // clé étrangère : la table mission référence l'équipe
                return false;
            }
            throw $ex;
        }
    }

    /**
     * Remplace les lignes competence et agent de l'équipe. Un agent coché quitte son ancienne équipe
     * (un agent n'a qu'une équipe : utilisateur_id est la clé de la table agent) ; un agent décoché reste sans équipe.
     */
    private function ecrireLiens(Equipe $e): void
    {
        $id = ['id' => $e->getId()];
        $this->pdo->prepare('DELETE FROM competence WHERE equipe_id = :id')->execute($id);
        $req = $this->pdo->prepare('INSERT INTO competence (equipe_id, categorie_id) VALUES (:id, :cat)');
        foreach ($e->getCategories() as $c) {
            $req->execute($id + ['cat' => $c->getId()]);
        }
        $this->pdo->prepare('DELETE FROM agent WHERE equipe_id = :id')->execute($id);
        $req = $this->pdo->prepare('INSERT INTO agent (utilisateur_id, equipe_id) VALUES (:uid, :id)
            ON DUPLICATE KEY UPDATE equipe_id = VALUES(equipe_id)');
        foreach ($e->getAgents() as $a) {
            $req->execute($id + ['uid' => $a->getId()]);
        }
    }

    /** Exécute $f dans une transaction : tout est écrit, ou rien si une requête échoue. */
    private function transaction(callable $f): void
    {
        $this->pdo->beginTransaction();
        try {
            $f();
            $this->pdo->commit();
        } catch (Throwable $ex) {
            $this->pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Charge les équipes puis leurs compétences et leurs agents : trois requêtes en tout, pas trois par équipe.
     * @param string $where condition écrite dans cette classe, jamais une saisie
     * @param array $params valeurs des paramètres nommés de $where (requête préparée)
     * @return Equipe[]
     */
    private function charger(string $where, array $params = []): array
    {
        $req = $this->pdo->prepare("SELECT e.id, e.nom, e.service FROM equipe e $where ORDER BY e.nom");
        $req->execute($params);
        $equipes = [];
        foreach ($req->fetchAll() as $l) {
            $equipes[$l['id']] = new Equipe((int) $l['id'], $l['nom'], $l['service']);
        }
        if (!$equipes) {
            return [];
        }
        $req = $this->pdo->prepare("SELECT co.equipe_id, c.id, c.libelle FROM competence co
            JOIN categorie c ON c.id = co.categorie_id JOIN equipe e ON e.id = co.equipe_id $where ORDER BY c.libelle");
        $req->execute($params);
        $categories = [];
        foreach ($req->fetchAll() as $l) {
            $categories[$l['equipe_id']][] = new Categorie((int) $l['id'], $l['libelle']);
        }
        $req = $this->pdo->prepare("SELECT a.equipe_id, u.id, u.nom, u.prenom, u.email, u.ville FROM agent a
            JOIN utilisateur u ON u.id = a.utilisateur_id JOIN equipe e ON e.id = a.equipe_id $where ORDER BY u.nom, u.prenom");
        $req->execute($params);
        $agents = [];
        foreach ($req->fetchAll() as $l) {
            $agents[$l['equipe_id']][] = new Utilisateur((int) $l['id'], $l['nom'], $l['prenom'], $l['email'], '', $l['ville'], 'agent');
        }
        foreach ($equipes as $id => $e) {
            $e->setCategories($categories[$id] ?? []);
            $e->setAgents($agents[$id] ?? []);
        }
        return array_values($equipes);
    }
}
