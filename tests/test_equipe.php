<?php
/**
 * @file test_equipe.php
 * @brief Teste le CRUD des équipes (compétences N-N, agents 1-N), les droits, la validation et le XSS via HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_equipe.php [url]
 * Crée puis supprime une équipe de test et remet l'agent déplacé dans son équipe.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$e = "$base?controleur=equipe&methode=";
$dao = new EquipeDao();
$ids = fn(array $objets) => array_map(fn($o) => $o->getId(), $objets);
$equipeDe = fn(int $agent) => Bd::getInstance()->getConnexion()->query("SELECT equipe_id FROM agent WHERE utilisateur_id = $agent")->fetchColumn();
$valide = ['nom' => '<script>alert(1)</script> Équipe test', 'service' => 'Voirie', 'categories' => ['1', '2'], 'agents' => ['3']];

// DAO : compétences et agents chargés avec l'équipe
$voirie = $dao->findById(1);
assert($voirie->getNom() === 'Équipe Voirie Nord' && $ids($voirie->getCategories()) === [5, 1] && $ids($voirie->getAgents()) === [2]);
assert($dao->findById(999) === null && count($dao->findAll()) === 3);
// transaction : une compétence inexistante fait échouer l'écriture, et l'équipe n'est pas créée non plus
try {
    $dao->insert(new Equipe(null, 'Équipe fantôme', 'X', [new Categorie(999, 'Inconnue')]));
    assert(false);
} catch (PDOException) {
    assert(!$dao->nomPris('Équipe fantôme'));
}

// visiteur envoyé vers la connexion ; citoyen et agent refusés
assert(req("{$e}lister")[1] === 'index.php?controleur=utilisateur&methode=connexion');
foreach (['lea.martin@exemple.fr', 'agent.voirie@urbainpact.fr'] as $email) {
    connecter($email);
    assert(req("{$e}lister")[0] === 403 && req("{$e}creer")[0] === 403 && req("{$e}afficher&id=1")[0] === 403);
    assert(req("{$e}supprimer&id=2", ['csrf' => jeton()])[0] === 403 && $dao->findById(2) !== null);
    assert(!str_contains(req("$base?controleur=signalement&methode=lister")[2], 'controleur=equipe'));
    deconnecter();
}

connecter('direction@urbainpact.fr');
[$code, , $corps] = req("{$e}lister");
assert($code === 200 && str_contains($corps, 'Équipe Lumière') && str_contains($corps, 'Mobilier urbain') && str_contains($corps, 'Paul Durand'));
assert(str_contains($corps, 'controleur=equipe&amp;methode=lister"><i class="bi bi-person-gear me-1" aria-hidden="true"></i>Équipes') && str_contains($corps, 'methode=afficher&amp;id=2">Équipe Lumière'));

// validation serveur : champs, nom déjà pris, ids absents de la liste, formulaire trafiqué
$corps = req("{$e}creer", ['csrf' => jeton(), 'nom' => 'ab', 'service' => '', 'categories' => ['999'], 'agents' => ['4']])[2];
foreach (['Au moins 3', 'obligatoire', 'au moins une compétence', 'Choisissez les agents'] as $msg) {
    assert(str_contains($corps, $msg), $msg);
}
assert(str_contains(req("{$e}creer", ['csrf' => jeton(), 'nom' => 'Équipe Lumière', 'service' => 'X1'])[2], 'déjà ce nom'));
assert(str_contains(req("{$e}creer", ['csrf' => jeton(), 'categories' => '1', 'agents' => ['3', '1 OR 1=1']] + $valide)[2], 'au moins une compétence'));
assert(str_contains(req("{$e}creer", ['csrf' => jeton(), 'agents' => ['3abc']] + $valide)[2], 'Choisissez les agents'));
assert(count($dao->findAll()) === 3);
assert(req("{$e}creer", $valide)[0] === 403); // sans jeton CSRF

// création : compétences 1 et 2, l'agent 3 quitte l'équipe Lumière
assert(req("{$e}creer", ['csrf' => jeton()] + $valide)[1] === 'index.php?controleur=equipe&methode=lister');
$corps = req("{$e}lister")[2];
assert(str_contains($corps, '&lt;script&gt;alert(1)&lt;/script&gt; Équipe test') && !str_contains($corps, '<script>alert(1)'));
$nouvelle = array_values(array_filter($dao->findAll(), fn($x) => $x->getService() === 'Voirie' && $x->getId() > 3))[0];
$id = $nouvelle->getId();
assert($ids($nouvelle->getCategories()) === [2, 1] && $ids($nouvelle->getAgents()) === [3] && (int) $equipeDe(3) === $id);
assert($dao->findById(2)->getAgents() === []);
$corps = req("{$e}modifier&id=$id")[2];
assert(preg_match('/value="1" selected/', $corps) && preg_match('/id="agent-3" value="3" checked/', $corps));
assert(str_contains($corps, '(actuellement : Équipe Voirie Nord)')); // l'agent 2, pas encore dans cette équipe

// modification : une seule compétence, l'agent 3 décoché reste sans équipe ; ids en double comptés une fois
assert(req("{$e}modifier&id=$id", ['csrf' => jeton(), 'nom' => 'Équipe test', 'service' => 'Propreté', 'categories' => ['3', '3']])[1]
    === 'index.php?controleur=equipe&methode=lister');
$modifiee = $dao->findById($id);
assert($modifiee->getNom() === 'Équipe test' && $ids($modifiee->getCategories()) === [3] && $modifiee->getAgents() === []);
assert($equipeDe(3) === false);
assert(req("{$e}modifier&id=999")[0] === 404);
$corps = req("{$e}afficher&id=$id")[2];
assert(str_contains($corps, 'Équipe test') && str_contains($corps, 'Propreté') && str_contains($corps, 'Aucun agent'));
assert(str_contains(req("{$e}afficher&id=1")[2], 'Paul Durand') && req("{$e}afficher&id=999")[0] === 404);

// suppression : GET ignoré, sans jeton refusée, équipe avec missions protégée
assert(req("{$e}supprimer&id=$id")[1] === 'index.php?controleur=equipe&methode=lister' && $dao->findById($id));
assert(req("{$e}supprimer&id=$id", [])[0] === 403 && $dao->findById($id));
assert(req("{$e}supprimer&id=1", ['csrf' => jeton()])[0] === 400 && count($dao->findById(1)->getAgents()) === 1);
assert(req("{$e}supprimer&id=$id", ['csrf' => jeton()])[1] === 'index.php?controleur=equipe&methode=lister');
assert($dao->findById($id) === null);

// remise en état : l'agent 3 revient dans l'équipe Lumière
$lumiere = $dao->findById(2);
$lumiere->setAgents([(new UtilisateurDao())->findById(3)]);
$dao->update($lumiere);
assert((int) $equipeDe(3) === 2 && $ids($dao->findById(2)->getCategories()) === [2]);
deconnecter();

echo "OK\n";
