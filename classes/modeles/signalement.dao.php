<?php
/**
 * @file signalement.dao.php
 * @brief Accès à la table signalement, avec sa catégorie et son auteur.
 */
/** Accès à la table signalement, avec sa catégorie et son auteur. */
class SignalementDao
{
    /** Début des requêtes de lecture : le signalement avec sa catégorie et le nom de son auteur. */
    private const SELECT = "SELECT s.id, s.titre, s.description, s.latitude, s.longitude, s.statut, s.nb_votes,
            s.approuve, s.date_creation, s.date_resolution, s.utilisateur_id, s.categorie_id,
            c.libelle, CONCAT(u.prenom, ' ', u.nom) AS auteur
        FROM signalement s
        JOIN categorie c ON c.id = s.categorie_id
        JOIN utilisateur u ON u.id = s.utilisateur_id";
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /**
     * @param bool $tous true pour tous les signalements (direction, agents)
     * @param int|null $utilisateurId sinon : les approuvés, plus ceux de cet auteur s'il est donné
     * @param array $filtres filtres déjà validés, tous facultatifs : categorie (id), statut,
     * du et au (dates AAAA-MM-JJ de création, incluses)
     * @return Signalement[] par priorité : meilleur score d'abord, puis du plus récent au plus ancien
     */
    public function findAll(bool $tous, ?int $utilisateurId = null, array $filtres = []): array
    {
        $conditions = $tous ? [] : ['(s.approuve OR s.utilisateur_id = :uid)'];
        $params = $tous ? [] : ['uid' => $utilisateurId ?? 0];
        $sql = ['categorie' => 's.categorie_id = :categorie', 'statut' => 's.statut = :statut',
            'du' => 's.date_creation >= :du', 'au' => 's.date_creation < DATE_ADD(:au, INTERVAL 1 DAY)'];
        foreach (array_intersect_key($filtres, $sql) as $nom => $valeur) {
            $conditions[] = $sql[$nom];
            $params[$nom] = $valeur;
        }
        $req = $this->pdo->prepare(self::SELECT . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
            . ' ORDER BY s.nb_votes DESC, s.date_creation DESC, s.id DESC');
        $req->execute($params);
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Signalement|null le signalement, ou null si l'id n'existe pas */
    public function findById(int $id): ?Signalement
    {
        $req = $this->pdo->prepare(self::SELECT . ' WHERE s.id = :id');
        $req->execute(['id' => $id]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** @return array nombre de signalements approuvés (donc publics) par statut, chaque clé de Signalement::STATUTS présente */
    public function compterParStatut(): array
    {
        $req = $this->pdo->query('SELECT statut, COUNT(*) FROM signalement WHERE approuve GROUP BY statut');
        return $req->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(array_keys(Signalement::STATUTS), 0);
    }

    /** Enregistre un nouveau signalement (non traité, non approuvé) et lui donne son id. */
    public function insert(Signalement $s): void
    {
        $req = $this->pdo->prepare('INSERT INTO signalement (titre, description, latitude, longitude, categorie_id, utilisateur_id)
            VALUES (:titre, :description, :lat, :lon, :cat, :uid)');
        $req->execute($this->champsModifiables($s) + ['uid' => $s->getUtilisateurId()]);
        $s->setId((int) $this->pdo->lastInsertId());
    }

    /** Met à jour les champs du formulaire ; le statut et les votes ne changent pas ici. */
    public function update(Signalement $s): void
    {
        $req = $this->pdo->prepare('UPDATE signalement SET titre = :titre, description = :description,
            latitude = :lat, longitude = :lon, categorie_id = :cat, approuve = :approuve WHERE id = :id');
        $req->execute($this->champsModifiables($s) + ['approuve' => (int) $s->isApprouve(), 'id' => $s->getId()]);
    }

    /** Supprime le signalement ; ses votes, photos et missions partent avec (ON DELETE CASCADE). */
    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM signalement WHERE id = :id')->execute(['id' => $id]);
    }

    /** @return array paramètres communs à insert() et update() */
    private function champsModifiables(Signalement $s): array
    {
        return ['titre' => $s->getTitre(), 'description' => $s->getDescription(), 'lat' => $s->getLatitude(),
            'lon' => $s->getLongitude(), 'cat' => $s->getCategorie()->getId()];
    }

    /** Transforme une ligne (signalement + catégorie + auteur) en objet Signalement. */
    private function hydrate(array $l): Signalement
    {
        return new Signalement((int) $l['id'], $l['titre'], $l['description'], $l['latitude'], $l['longitude'],
            new Categorie((int) $l['categorie_id'], $l['libelle']), (int) $l['utilisateur_id'], $l['statut'],
            (int) $l['nb_votes'], (bool) $l['approuve'], $l['date_creation'], $l['date_resolution'], $l['auteur']);
    }
}
