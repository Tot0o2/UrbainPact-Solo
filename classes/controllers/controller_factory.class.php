<?php
/**
 * @file controller_factory.class.php
 * @brief Instancie le contrôleur demandé dans l'URL.
 */
/** Instancie le contrôleur demandé dans l'URL. */
class ControllerFactory
{
    /**
     * @param string $controleur nom court, ex. « signalement » pour ControllerSignalement
     * @param \Twig\Loader\FilesystemLoader $loader chargeur des templates, transmis au contrôleur
     * @param \Twig\Environment $twig environnement Twig, transmis au contrôleur
     * @return Controller le contrôleur instancié
     * @throws Exception si le contrôleur n'existe pas
     */
    public static function getController(string $controleur, \Twig\Loader\FilesystemLoader $loader, \Twig\Environment $twig): Controller
    {
        $classe = 'Controller' . ucfirst(strtolower($controleur));
        if (!class_exists($classe) || !is_subclass_of($classe, Controller::class)) {
            throw new Exception("Le contrôleur « $controleur » n'existe pas.");
        }
        return new $classe($loader, $twig);
    }
}
