<?php
/**
 * @file categorie.dao.php
 * @brief Accès à la table categorie.
 */
/** Accès à la table categorie. */
class CategorieDao
{
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Categorie[] toutes les catégories, par ordre alphabétique */
    public function findAll(): array
    {
        $req = $this->pdo->query('SELECT id, libelle FROM categorie ORDER BY libelle');
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Categorie|null la catégorie, ou null si l'id n'existe pas */
    public function findById(int $id): ?Categorie
    {
        $req = $this->pdo->prepare('SELECT id, libelle FROM categorie WHERE id = :id');
        $req->execute(['id' => $id]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** Transforme une ligne de la table en objet Categorie. */
    private function hydrate(array $ligne): Categorie
    {
        return new Categorie((int) $ligne['id'], $ligne['libelle']);
    }
}
