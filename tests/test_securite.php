<?php
/**
 * @file test_securite.php
 * @brief Tests des correctifs de l'audit de sécurité, via HTTP sur la base de test.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_securite.php [url]
 * Crée puis supprime un signalement de test.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

/** @return string les en-têtes de la réponse à $url, en minuscules */
function entetes(string $url, array $cookies = []): string
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOBODY => true,
        CURLOPT_COOKIE => http_build_query($cookies, '', '; ')]);
    return strtolower(curl_exec($c));
}

// erreur imprévue (paramètre en tableau) : 500 avec un message neutre, sans chemin ni nom de classe
[$code, , $corps] = req("$base?controleur[]=x");
assert($code === 500 && str_contains($corps, 'Une erreur est survenue') && !str_contains($corps, 'TypeError'));
assert(req("$base?controleur=signalement&methode[]=x")[0] === 500);
// erreur prévue : son message reste affiché
assert(str_contains(req("$base?controleur=inconnu")[2], 'n&#039;existe pas'));

// clickjacking : le site refuse d'être affiché dans une iframe
assert(str_contains(entetes($base), 'x-frame-options: deny'));

// fixation de session : un identifiant inventé est remplacé par un nouveau
assert(preg_match('/set-cookie: phpsessid=(?!inventeparlattaquant)/', entetes($base, ['PHPSESSID' => 'inventeparlattaquant'])) === 1);

// modération : un signalement approuvé puis modifié par son auteur redevient en attente (invisible des visiteurs)
$pdo = Bd::getInstance()->getConnexion();
$champs = ['titre' => 'Test sécurité', 'description' => 'Description de test', 'categorie_id' => 1,
    'latitude' => '43.49', 'longitude' => '-1.47'];
connecter('lea.martin@exemple.fr');
preg_match('/id=(\d+)/', req("$base?controleur=signalement&methode=creer", ['csrf' => jeton()] + $champs)[1], $m);
$id = (int) $m[1];
$pdo->exec("UPDATE signalement SET approuve = 1 WHERE id = $id");
req("$base?controleur=signalement&methode=modifier&id=$id", ['csrf' => jeton(), 'titre' => 'Texte changé après approbation'] + $champs);
deconnecter();
assert(req("$base?controleur=signalement&methode=afficher&id=$id")[0] === 404);
// la direction, elle, garde l'approbation quand elle modifie
connecter('direction@urbainpact.fr');
req("$base?controleur=signalement&methode=modifier&id=$id", ['csrf' => jeton(), 'approuve' => 1] + $champs);
deconnecter();
assert(req("$base?controleur=signalement&methode=afficher&id=$id")[0] === 200);
$pdo->exec("DELETE FROM signalement WHERE id = $id");

echo "OK\n";
