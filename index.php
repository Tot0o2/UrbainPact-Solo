<?php
/**
 * @file index.php
 * @brief Point d'entrée unique : index.php?controleur=xxx&methode=yyy
 */

require_once __DIR__ . '/include.php';

$nomControleur = $_GET['controleur'] ?? 'accueil';
$methode = $_GET['methode'] ?? 'afficher';

try {
    $controleur = ControllerFactory::getController($nomControleur, $loader, $twig);
    $controleur->call($methode);
} catch (Exception $e) {
    http_response_code(in_array($e->getCode(), [400, 403], true) ? $e->getCode() : 404);
    echo $twig->render('erreur.html.twig', ['message' => $e->getMessage()]);
}
