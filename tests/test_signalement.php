<?php
/**
 * @file test_signalement.php
 * @brief Teste le CRUD des signalements, la carte, les droits par rôle, la validation et le XSS via HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_signalement.php [url]
 * Crée puis supprime un signalement de test.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$s = "$base?controleur=signalement&methode=";
$valide = ['titre' => '<script>alert(1)</script> Trottoir', 'description' => "Dalle descellée\ndevant l'école.",
    'categorie_id' => 1, 'latitude' => '43.4901', 'longitude' => '-1.4752'];

// visiteur : voit les approuvés, pas le signalement 5 en attente, ne peut pas créer
[$code, , $corps] = req("{$s}lister");
assert($code === 200 && str_contains($corps, 'Lampadaire éteint') && !str_contains($corps, 'Haie qui déborde'));
assert(str_contains($corps, 'class="carte-signalements') && str_contains($corps, 'leaflet.js')); // les points de la carte viennent de la même liste
assert(req("{$s}afficher&id=5")[0] === 404);
assert(req("{$s}afficher&id=999")[0] === 404);
assert(req("{$s}creer")[1] === 'index.php?controleur=utilisateur&methode=connexion');

// agent : voit tout mais ne crée pas
connecter('agent.voirie@urbainpact.fr');
assert(str_contains(req("{$s}lister")[2], 'Haie qui déborde'));
assert(req("{$s}creer")[0] === 403);
deconnecter();

// citoyen : erreurs de validation serveur, puis création
connecter('lea.martin@exemple.fr');
$corps = req("{$s}creer", ['csrf' => jeton(), 'titre' => 'abc', 'description' => '', 'categorie_id' => 999,
    'latitude' => '91', 'longitude' => 'abc'])[2];
foreach (['Au moins 5', 'obligatoire', 'Choisissez une catégorie', '90 au maximum', 'Format invalide'] as $msg) {
    assert(str_contains($corps, $msg), $msg);
}
assert(req("{$s}creer", $valide)[0] === 403); // sans jeton CSRF
$loc = req("{$s}creer", ['csrf' => jeton()] + $valide)[1];
assert(preg_match('/methode=afficher&id=(\d+)$/', $loc, $m) === 1);
$id = (int) $m[1];
$corps = req("{$s}afficher&id=$id")[2];
assert(str_contains($corps, '&lt;script&gt;') && !str_contains($corps, '<script>alert'));
assert(str_contains($corps, "Dalle descellée<br />") && str_contains($corps, 'En attente'));
$corps = req("{$s}lister")[2];
assert(str_contains($corps, 'Trottoir') && !str_contains($corps, '<script>alert')); // l'auteur voit le sien en attente, échappé jusque dans la carte
assert(str_contains(req("{$s}modifier&id=$id")[2], 'class="carte-position'));

// l'auteur modifie le sien, mais pas celui d'un autre ni un signalement déjà en cours
assert(req("{$s}modifier&id=$id", ['csrf' => jeton(), 'titre' => 'Trottoir abîmé', 'approuve' => '1'] + $valide)[1] === 'index.php?controleur=signalement&methode=afficher&id=' . $id);
$modifie = (new SignalementDao())->findById($id);
assert($modifie->getTitre() === 'Trottoir abîmé' && !$modifie->isApprouve()); // un citoyen ne peut pas s'auto-approuver
assert(req("{$s}modifier&id=2")[0] === 403);
assert(req("{$s}modifier&id=1")[0] === 403); // le sien, mais en cours
deconnecter();

// autre citoyen : ne voit pas le signalement en attente
connecter('hugo.garcia@exemple.fr');
assert(req("{$s}afficher&id=$id")[0] === 404);
assert(req("{$s}supprimer&id=$id", ['csrf' => jeton()])[0] === 404);
deconnecter();

// direction : approuve, puis supprime
connecter('direction@urbainpact.fr');
assert(str_contains(req("{$s}modifier&id=$id")[2], 'name="approuve"'));
req("{$s}modifier&id=$id", ['csrf' => jeton(), 'approuve' => '1'] + $valide);
assert((new SignalementDao())->findById($id)->isApprouve());
assert(req("{$s}supprimer&id=$id")[1] === 'index.php?controleur=signalement&methode=lister'); // GET : rien n'est supprimé
assert((new SignalementDao())->findById($id) !== null);
assert(req("{$s}supprimer&id=$id", ['csrf' => jeton()])[1] === 'index.php?controleur=signalement&methode=lister');
assert((new SignalementDao())->findById($id) === null);
deconnecter();

unlink($cookies);
echo "OK\n";
