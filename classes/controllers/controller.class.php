<?php
/**
 * @file controller.class.php
 * @brief Classe mère de tous les contrôleurs.
 */
/** Classe mère de tous les contrôleurs. */
class Controller
{
    /** Chargeur des templates Twig (dossier templates/). */
    protected \Twig\Loader\FilesystemLoader $loader;
    /** Environnement Twig qui rend les vues. */
    protected \Twig\Environment $twig;
    /** Copie de $_GET (paramètres de l'URL). */
    protected array $get;
    /** Copie de $_POST (champs du formulaire envoyé). */
    protected array $post;

    /**
     * @param \Twig\Loader\FilesystemLoader $loader chargeur des templates, créé dans include.php
     * @param \Twig\Environment $twig environnement Twig, créé dans include.php
     */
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

    /**
     * Redirige le navigateur et arrête le script.
     * @param string $url adresse de destination
     */
    protected function rediriger(string $url): never
    {
        header("Location: $url");
        exit;
    }

    /**
     * Réserve la page aux utilisateurs connectés, et à certains rôles si on les précise.
     * Un visiteur est envoyé vers la connexion.
     * @param $roles rôles autorisés (citoyen, agent, direction) ; aucun = tout utilisateur connecté
     * @return array l'utilisateur connecté (id, prenom, nom, role)
     * @throws Exception code 403 si le rôle n'est pas autorisé
     */
    protected function exigerRole(string ...$roles): array
    {
        $u = $_SESSION['utilisateur'] ?? null;
        if (!$u) {
            $this->rediriger('index.php?controleur=utilisateur&methode=connexion');
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            throw new Exception('Accès refusé : cette page est réservée au rôle ' . implode(' ou ', $roles) . '.', 403);
        }
        return $u;
    }

    /**
     * Vérifie le jeton anti-CSRF envoyé par un formulaire POST.
     * @throws Exception code 403 si le jeton manque ou ne correspond pas
     */
    protected function verifierCsrf(): void
    {
        if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($this->post['csrf'] ?? ''))) {
            throw new Exception('Formulaire expiré ou invalide, rechargez la page.', 403);
        }
    }

    /** @return PDO la connexion BDD (ouverte seulement au premier appel). */
    protected function getPdo(): PDO
    {
        return Bd::getInstance()->getConnexion();
    }
}
