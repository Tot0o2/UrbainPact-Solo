<?php
/**
 * @file test_connexion.php
 * @brief Teste connexion, rôles, CSRF et inscription via HTTP sur la base de test.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_connexion.php [url]
 * Crée puis supprime un compte citoyen de test.
 */
require_once __DIR__ . '/../include.php';

$base = ($argv[1] ?? 'http://localhost:8000') . '/index.php';
$cookies = tempnam(sys_get_temp_dir(), 'up');

/** Envoie une requête en gardant les cookies ; renvoie [code HTTP, en-tête Location, corps]. */
function req(string $url, ?array $post = null): array
{
    global $cookies;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies, CURLOPT_COOKIEFILE => $cookies]);
    if ($post !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $rep = curl_exec($c);
    $taille = curl_getinfo($c, CURLINFO_HEADER_SIZE);
    preg_match('/^Location: (.*)$/mi', substr($rep, 0, $taille), $m);
    return [curl_getinfo($c, CURLINFO_RESPONSE_CODE), trim($m[1] ?? ''), substr($rep, $taille)];
}

/** @return string le jeton CSRF lu dans le formulaire de connexion */
function jeton(): string
{
    global $base;
    preg_match('/name="csrf" value="([0-9a-f]+)"/', req("$base?controleur=utilisateur&methode=connexion")[2], $m);
    return $m[1];
}

$lister = "$base?controleur=utilisateur&methode=lister";
$connexion = "$base?controleur=utilisateur&methode=connexion";

// visiteur : envoyé vers la connexion
assert(req($lister)[1] === 'index.php?controleur=utilisateur&methode=connexion');

// sans jeton CSRF : refusé
assert(req($connexion, ['email' => 'direction@urbainpact.fr', 'mot_de_passe' => 'motdepasse'])[0] === 403);

// mauvais mot de passe
[$code, $loc, $corps] = req($connexion, ['csrf' => jeton(), 'email' => 'direction@urbainpact.fr', 'mot_de_passe' => 'faux']);
assert($code === 200 && $loc === '' && str_contains($corps, 'Email ou mot de passe incorrect'));

// citoyen connecté : pas accès à la page direction
assert(req($connexion, ['csrf' => jeton(), 'email' => 'lea.martin@exemple.fr', 'mot_de_passe' => 'motdepasse'])[1] === 'index.php');
assert(str_contains(req($base)[2], 'Déconnexion'));
assert(req($lister)[0] === 403);
req("$base?controleur=utilisateur&methode=deconnexion", ['csrf' => jeton()]);
assert(str_contains(req($base)[2], 'Inscription'));

// direction : accès à la liste des utilisateurs
req($connexion, ['csrf' => jeton(), 'email' => 'direction@urbainpact.fr', 'mot_de_passe' => 'motdepasse']);
[$code, , $corps] = req($lister);
assert($code === 200 && str_contains($corps, 'agent.voirie@urbainpact.fr'));
req("$base?controleur=utilisateur&methode=deconnexion", ['csrf' => jeton()]);

// inscription : erreurs serveur, puis création d'un citoyen même si on force le rôle
$inscription = "$base?controleur=utilisateur&methode=inscription";
$corps = req($inscription, ['csrf' => jeton(), 'nom' => '', 'prenom' => 'A', 'email' => 'lea.martin@exemple.fr',
    'ville' => 'Bayonne', 'mot_de_passe' => 'court', 'confirmation' => 'autre'])[2];
foreach (['déjà utilisée', 'Au moins 8', 'pas identiques', 'obligatoire'] as $msg) {
    assert(str_contains($corps, $msg), $msg);
}
assert(str_contains(req($inscription, ['csrf' => jeton(), 'nom' => 'Test', 'prenom' => '<script>', 'email' => 'pas-un-email',
    'ville' => 'Bayonne', 'mot_de_passe' => 'motdepasse', 'confirmation' => 'motdepasse'])[2], 'Format invalide'));
$email = 'test.inscription@exemple.fr';
$loc = req($inscription, ['csrf' => jeton(), 'nom' => "D'Artagnan-Hélène", 'prenom' => 'Toto', 'email' => $email,
    'ville' => 'Anglet', 'mot_de_passe' => 'motdepasse', 'confirmation' => 'motdepasse', 'role' => 'direction'])[1];
assert($loc === 'index.php');
assert(str_contains(req($base)[2], 'Toto · Citoyen'));
$u = (new UtilisateurDao())->findByEmail($email);
assert($u->getRole() === 'citoyen' && password_verify('motdepasse', $u->getMotDePasse()));
Bd::getInstance()->getConnexion()->prepare('DELETE FROM utilisateur WHERE id = ?')->execute([$u->getId()]);

unlink($cookies);
echo "OK\n";
