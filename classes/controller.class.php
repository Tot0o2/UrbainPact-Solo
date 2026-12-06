<?php
/**
 * @file controller.class.php
 * @brief Classe mère de tous les contrôleurs.
 */
class Controller
{
    protected \Twig\Loader\FilesystemLoader $loader;
    protected \Twig\Environment $twig;
    protected array $get;
    protected array $post;

    public function __construct(\Twig\Loader\FilesystemLoader $loader, \Twig\Environment $twig)
    {
        $this->loader = $loader;
        $this->twig = $twig;
        $this->get = $_GET;
        $this->post = $_POST;
    }

    /**
     * Appelle une méthode publique du contrôleur.
     * @param string $methode nom de la méthode demandée dans l'URL
     * @throws Exception si la méthode n'existe pas
     */
    public function call(string $methode): mixed
    {
        // seules les méthodes publiques des contrôleurs enfants sont appelables depuis l'URL
        $r = method_exists($this, $methode) ? new ReflectionMethod($this, $methode) : null;
        if (!$r || !$r->isPublic() || $r->getDeclaringClass()->getName() === Controller::class) {
            throw new Exception("La méthode « $methode » n'existe pas dans " . static::class);
        }
        return $this->$methode();
    }

    /** @return PDO la connexion BDD (ouverte seulement au premier appel). */
    protected function getPdo(): PDO
    {
        return Bd::getInstance()->getConnexion();
    }
}
