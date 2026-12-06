<?php
/**
 * @file bd.class.php
 * @brief Connexion PDO à la base MySQL, partagée via le patron Singleton.
 */
class Bd
{
    private static ?Bd $instance = null;
    private PDO $pdo;

    /** Constructeur privé : passer par Bd::getInstance(). */
    private function __construct()
    {
        $c = CONFIG['bd'];
        $dsn = "mysql:host={$c['hote']};port={$c['port']};dbname={$c['nom']};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $c['utilisateur'], $c['mot_de_passe'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /** @return Bd l'unique instance, créée à la première demande. */
    public static function getInstance(): Bd
    {
        return self::$instance ??= new Bd();
    }

    /** @return PDO la connexion, à utiliser avec des requêtes préparées. */
    public function getConnexion(): PDO
    {
        return $this->pdo;
    }

    /** Empêche la copie du Singleton. */
    private function __clone() {}

    /** Empêche la désérialisation du Singleton. */
    public function __wakeup()
    {
        throw new Exception("Impossible de désérialiser un Singleton.");
    }
}
