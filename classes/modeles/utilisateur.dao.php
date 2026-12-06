<?php
/**
 * @file utilisateur.dao.php
 * @brief Accès à la table utilisateur.
 */
/** Accès à la table utilisateur. */
class UtilisateurDao
{
    /** Colonnes lues pour construire un Utilisateur. */
    private const COLONNES = 'id, nom, prenom, email, mot_de_passe, ville, role';
    /** Connexion à la base. */
    private PDO $pdo;

    /** @param PDO|null $pdo connexion, par défaut celle du Singleton Bd */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Bd::getInstance()->getConnexion();
    }

    /** @return Utilisateur[] tous les utilisateurs, triés par nom */
    public function findAll(): array
    {
        $req = $this->pdo->query('SELECT ' . self::COLONNES . ' FROM utilisateur ORDER BY nom, prenom');
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Utilisateur[] les utilisateurs de ce rôle, triés par nom */
    public function findByRole(string $role): array
    {
        $req = $this->pdo->prepare('SELECT ' . self::COLONNES . ' FROM utilisateur WHERE role = :role ORDER BY nom, prenom');
        $req->execute(['role' => $role]);
        return array_map([$this, 'hydrate'], $req->fetchAll());
    }

    /** @return Utilisateur|null l'utilisateur, ou null si l'id n'existe pas */
    public function findById(int $id): ?Utilisateur
    {
        return $this->findOne('id = :v', $id);
    }

    /** @return Utilisateur|null l'utilisateur de cet email (sert à la connexion) */
    public function findByEmail(string $email): ?Utilisateur
    {
        return $this->findOne('email = :v', $email);
    }

    /**
     * Enregistre un nouvel utilisateur et lui donne son id.
     * Le mot de passe doit déjà être haché avec password_hash().
     * @throws PDOException si l'email est déjà pris (contrainte UNIQUE)
     */
    public function insert(Utilisateur $u): void
    {
        $req = $this->pdo->prepare('INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, ville, role)
            VALUES (:nom, :prenom, :email, :mdp, :ville, :role)');
        $req->execute([
            'nom' => $u->getNom(), 'prenom' => $u->getPrenom(), 'email' => $u->getEmail(),
            'mdp' => $u->getMotDePasse(), 'ville' => $u->getVille(), 'role' => $u->getRole(),
        ]);
        $u->setId((int) $this->pdo->lastInsertId());
    }

    /** Cherche un seul utilisateur ; $condition est une constante de cette classe, jamais une saisie. */
    private function findOne(string $condition, int|string $valeur): ?Utilisateur
    {
        $req = $this->pdo->prepare('SELECT ' . self::COLONNES . " FROM utilisateur WHERE $condition");
        $req->execute(['v' => $valeur]);
        $ligne = $req->fetch();
        return $ligne ? $this->hydrate($ligne) : null;
    }

    /** Transforme une ligne de la table en objet Utilisateur. */
    private function hydrate(array $ligne): Utilisateur
    {
        return new Utilisateur((int) $ligne['id'], $ligne['nom'], $ligne['prenom'], $ligne['email'],
            $ligne['mot_de_passe'], $ligne['ville'], $ligne['role']);
    }
}
