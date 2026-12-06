<?php
/**
 * @file index.php
 * @brief Point d'entrée unique : index.php?controleur=xxx&methode=yyy
 */

require_once __DIR__ . '/include.php';

/** Nom court du contrôleur demandé (paramètre controleur de l'URL), accueil par défaut. */
$nomControleur = $_GET['controleur'] ?? 'accueil';
/** Méthode demandée (paramètre methode de l'URL), afficher par défaut. */
$methode = $_GET['methode'] ?? 'afficher';

try {
    $controleur = ControllerFactory::getController($nomControleur, $loader, $twig);
    $controleur->call($methode);
} catch (Throwable $e) {
    if (get_class($e) === Exception::class) {
        // erreur prévue, levée par nos contrôleurs : son message est fait pour l'utilisateur
        http_response_code(in_array($e->getCode(), [400, 403], true) ? $e->getCode() : 404);
        echo $twig->render('erreur.html.twig', ['message' => $e->getMessage()]);
    } else {
        // erreur imprévue (BDD, PHP) : le détail va dans le journal du serveur, jamais à l'écran
        error_log((string) $e);
        http_response_code(500);
        echo $twig->render('erreur.html.twig', ['message' => 'Une erreur est survenue, réessayez plus tard.']);
    }
}
