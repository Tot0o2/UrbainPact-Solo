<?php
/**
 * @file test_mission.php
 * @brief Teste l'attribution des signalements aux équipes compétentes, la réattribution, l'annulation,
 * le statut du signalement, les droits et la validation via HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_mission.php [url]
 * Attribue puis annule une mission sur le signalement 2 : la base revient à son état de départ.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$m = "$base?controleur=mission&methode=";
$pdo = Bd::getInstance()->getConnexion();
$dao = new MissionDao();
$ids = fn(array $objets) => array_map(fn($o) => $o->getId(), $objets);
$statut = fn(int $s) => (new SignalementDao())->findById($s)->getStatut();
$detail = "$base?controleur=signalement&methode=afficher&id=";

// DAO : équipes compétentes, mission active d'un signalement
assert($ids((new EquipeDao())->findByCompetence(2)) === [2] && $ids((new EquipeDao())->findByCompetence(4)) === [3]);
assert($dao->findActive(1)->getEquipe()->getNom() === 'Équipe Voirie Nord' && $dao->findActive(4) === null);
assert(count($dao->findAll()) === 2 && !$dao->findById(2)->estActive());

// visiteur envoyé vers la connexion ; citoyen et agent refusés
assert(req("{$m}lister")[1] === 'index.php?controleur=utilisateur&methode=connexion');
foreach (['hugo.garcia@exemple.fr', 'agent.voirie@urbainpact.fr'] as $email) {
    connecter($email);
    assert(req("{$m}lister")[0] === 403 && req("{$m}creer&id=2")[0] === 403 && req("{$m}modifier&id=1")[0] === 403);
    assert(req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => '2'])[0] === 403 && $dao->findActive(2) === null);
    assert(req("{$m}supprimer&id=1", ['csrf' => jeton()])[0] === 403 && $dao->findById(1));
    $corps = req("{$detail}1")[2];
    assert(str_contains($corps, 'Confiée à <strong>Équipe Voirie Nord</strong>') && !str_contains($corps, 'Réattribuer'));
    assert(!str_contains(req("{$detail}2")[2], 'Attribuer à une équipe'));
    deconnecter();
}

connecter('direction@urbainpact.fr');
[$code, , $corps] = req("{$m}lister");
assert($code === 200 && str_contains($corps, 'Nid-de-poule') && str_contains($corps, 'Clôturée'));
assert(str_contains($corps, 'controleur=mission&amp;methode=lister"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Missions') && substr_count($corps, '>Réattribuer<') === 1);

// seul un signalement approuvé et non traité s'attribue
assert(req("{$m}creer&id=5")[0] === 400 && req("{$m}creer&id=1")[0] === 400 && req("{$m}creer&id=4")[0] === 400);
assert(req("{$m}creer&id=999")[0] === 404);
$corps = req("{$detail}2")[2];
assert(str_contains($corps, 'aucune équipe') && str_contains($corps, 'methode=creer&amp;id=2'));

// seules les équipes compétentes sont proposées, et acceptées par le serveur
$corps = req("{$m}creer&id=2")[2];
assert(str_contains($corps, 'Équipe Lumière (Éclairage, 1 agent)') && !str_contains($corps, 'Équipe Voirie Nord'));
foreach (['1', '2abc', '', '2 OR 1=1'] as $equipe) {
    assert(str_contains(req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => $equipe])[2], 'Choisissez une équipe de la liste'), $equipe);
}
assert(req("{$m}creer&id=2", ['equipe_id' => '2'])[0] === 403); // sans jeton CSRF
assert($dao->findActive(2) === null && $statut(2) === 'non_traite');

// attribution : le signalement passe en cours, son auteur ne peut plus le modifier
assert(req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => '2'])[1] === 'index.php?controleur=signalement&methode=afficher&id=2');
$mission = $dao->findActive(2);
assert($mission->getEquipe()->getId() === 2 && $mission->getStatut() === 'attribuee' && $mission->getUtilisateurId() === 1);
assert($statut(2) === 'en_cours' && req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => '2'])[0] === 400);
assert(!$dao->insert(new Mission(null, 2, new Equipe(2), 1)) && count($dao->findAll()) === 3); // deuxième mission refusée
assert(str_contains(req("{$detail}2")[2], 'Confiée à <strong>Équipe Lumière</strong>'));

// réattribution : une équipe non compétente est refusée, une compétente remplace l'ancienne
$id = $mission->getId();
assert(str_contains(req("{$m}modifier&id=$id", ['csrf' => jeton(), 'equipe_id' => '3'])[2], 'Choisissez une équipe de la liste'));
$pdo->exec('INSERT INTO competence (equipe_id, categorie_id) VALUES (3, 2)');
$pdo->exec("UPDATE mission SET statut = 'en_cours' WHERE id = $id"); // l'équipe avait commencé
$corps = req("{$m}modifier&id=$id")[2];
assert(str_contains($corps, 'Actuellement confiée à Équipe Lumière') && preg_match('/value="2" selected/', $corps));
assert(req("{$m}modifier&id=$id", ['csrf' => jeton(), 'equipe_id' => '3'])[1] === 'index.php?controleur=signalement&methode=afficher&id=2');
$mission = $dao->findById($id);
assert($mission->getEquipe()->getId() === 3 && $mission->getStatut() === 'attribuee' && $statut(2) === 'en_cours');
assert(req("{$m}modifier&id=2")[0] === 400 && req("{$m}modifier&id=999")[0] === 404); // clôturée, inexistante

// annulation : GET ignoré, sans jeton refusée, mission clôturée gardée, puis le signalement redevient non traité
assert(req("{$m}supprimer&id=$id")[1] === 'index.php?controleur=mission&methode=lister' && $dao->findById($id));
assert(req("{$m}supprimer&id=$id", [])[0] === 403 && $dao->findById($id));
assert(req("{$m}supprimer&id=2", ['csrf' => jeton()])[0] === 400 && $dao->findById(2));
assert(req("{$m}supprimer&id=$id", ['csrf' => jeton()])[1] === 'index.php?controleur=signalement&methode=afficher&id=2');
assert($dao->findById($id) === null && $statut(2) === 'non_traite' && count($dao->findAll()) === 2);

// remise en état
$pdo->exec('DELETE FROM competence WHERE equipe_id = 3 AND categorie_id = 2');
deconnecter();

echo "OK\n";
