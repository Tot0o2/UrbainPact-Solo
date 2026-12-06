<?php
/**
 * @file test_vote.php
 * @brief Teste le vote des citoyens (voter, changer, retirer), le score, le tri par priorité et les droits, via HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_vote.php [url]
 * Part des données de test et les remet comme avant.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$voter = "$base?controleur=vote&methode=voter&id=";
$score = fn(int $id) => (new SignalementDao())->findById($id)->getNbVotes();
$vote = fn(int $sid, string $valeur) => req($voter . $sid, ['csrf' => jeton(), 'valeur' => $valeur]);
$lea = (new UtilisateurDao())->findByEmail('lea.martin@exemple.fr')->getId();
$dao = new VoteDao();

// signalement 3 (d'Inès) : score -1 + 1 = 0 au départ, Léa a voté contre
assert($score(3) === 0 && $dao->find($lea, 3)->getValeur() === -1);

// visiteur : pas de boutons, envoyé vers la connexion
assert(!str_contains(req("$base?controleur=signalement&methode=afficher&id=3")[2], 'methode=voter'));
assert(req($voter . 3, ['valeur' => '1'])[1] === 'index.php?controleur=utilisateur&methode=connexion');

// agent et direction ne votent pas
foreach (['agent.voirie@urbainpact.fr', 'direction@urbainpact.fr'] as $email) {
    connecter($email);
    assert(!str_contains(req("$base?controleur=signalement&methode=afficher&id=3")[2], 'methode=voter'));
    assert($vote(3, '1')[0] === 403);
    deconnecter();
}

connecter('lea.martin@exemple.fr');
$corps = req("$base?controleur=signalement&methode=afficher&id=3")[2];
assert(str_contains($corps, 'methode=voter') && preg_match('/value="-1" aria-pressed="true"/', $corps) === 1);
assert(req($voter . 3, ['valeur' => '1'])[0] === 403); // sans jeton CSRF
assert(req($voter . 3)[1] === 'index.php?controleur=signalement&methode=lister'); // GET : rien ne change
foreach (['2', '0', 'abc', '', '1 OR 1=1'] as $mauvais) {
    assert($vote(3, $mauvais)[0] === 400, $mauvais);
}
assert($score(3) === 0);

// changer d'avis : contre → pour (un seul vote, le score bouge de 2)
assert($vote(3, '1')[1] === 'index.php?controleur=signalement&methode=afficher&id=3');
assert($score(3) === 2 && $dao->find($lea, 3)->getValeur() === 1);
// revoter pareil retire le vote
$vote(3, '1');
assert($score(3) === 1 && $dao->find($lea, 3) === null);
// voter à nouveau
$vote(3, '-1');
assert($score(3) === 0 && $dao->find($lea, 3)->getValeur() === -1);

// pas de vote sur son propre signalement (1 est à Léa), ni sur un signalement invisible (5, en attente, à Hugo)
assert(!str_contains(req("$base?controleur=signalement&methode=afficher&id=1")[2], 'methode=voter'));
assert($vote(1, '1')[0] === 403 && $score(1) === 2);
assert($vote(5, '1')[0] === 404 && $vote(999, '1')[0] === 404 && $score(5) === 0);
deconnecter();

// tri par priorité : liste et DataTables par score décroissant
$corps = req("$base?controleur=signalement&methode=lister")[2];
assert(str_contains($corps, 'data-order=\'[[3, "desc"], [4, "desc"]]\''));
$scores = array_map(fn($s) => $s->getNbVotes(), (new SignalementDao())->findAll(true));
$tries = $scores;
rsort($tries);
assert($scores === $tries);

echo "OK\n";
