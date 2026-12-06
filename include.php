<?php
/**
 * @file include.php
 * @brief Fichier commun : autoload Composer, configuration et initialisation de Twig.
 */

require_once __DIR__ . '/vendor/autoload.php';

/** Chemin du fichier de configuration (accès BDD, nom de l'appli, mode debug). */
$fichierConfig = __DIR__ . '/config/config.json';
if (!file_exists($fichierConfig)) {
    die('Fichier config/config.json manquant : copiez config/config.example.json et remplissez-le.');
}
/** Configuration lue dans config/config.json, en tableau associatif. */
define('CONFIG', json_decode(file_get_contents($fichierConfig), true, 512, JSON_THROW_ON_ERROR));

/** Chargeur des templates Twig du dossier templates/. */
$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/templates');
/** Environnement Twig partagé par tous les contrôleurs. */
$twig = new \Twig\Environment($loader, [
    'debug' => CONFIG['app']['debug'],
    // shortcut: pas de cache Twig, à activer (dossier cache/) pour la mise en production sur Lakartxela
    'cache' => false,
]);
$twig->addGlobal('nomApp', CONFIG['app']['nom']);
// contrôleur demandé, pour surligner la rubrique courante du menu (simple comparaison, jamais affiché)
$twig->addGlobal('rubrique', $_GET['controleur'] ?? 'accueil');

// Le site ne peut pas être affiché dans une iframe d'un autre site (anti-clickjacking)
header('X-Frame-Options: DENY');
header_remove('X-Powered-By');

// Session : cookie inaccessible au JavaScript et non envoyé par les sites tiers (anti-CSRF) ;
// strict : un identifiant de session inventé par un attaquant est refusé (anti-fixation)
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
/** Jeton anti-CSRF, un par session, à mettre dans chaque formulaire POST. */
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$twig->addGlobal('csrf', $_SESSION['csrf']);
$twig->addGlobal('utilisateur', $_SESSION['utilisateur'] ?? null);
