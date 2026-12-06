<?php
/**
 * @file test_filtres_historique.php
 * @brief Teste les filtres de la liste des signalements (validation, droits, carte) et l'historique
 * des changements de statut (écrit avec chaque changement, affiché sur le détail), via le DAO et HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_filtres_historique.php [url]
 * Attribue puis annule une mission sur le signalement 2, puis remet la base dans son état de départ.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$l = "$base?controleur=signalement&methode=lister";
$pdo = Bd::getInstance()->getConnexion();
$dao = new SignalementDao();
// ids triés : l'ordre de priorité (votes) est testé ailleurs
$ids = function (array $liste): array { $ids = array_map(fn($s) => $s->getId(), $liste); sort($ids); return $ids; };
$aujourdhui = date('Y-m-d');
$demain = date('Y-m-d', strtotime('+1 day'));
$hier = date('Y-m-d', strtotime('-1 day'));
/** @return int[] ids des points de la carte de la page */
$points = function (string $corps): array {
    preg_match('/data-points="([^"]*)"/', $corps, $m);
    $ids = array_column(json_decode(html_entity_decode($m[1]), true), 'id');
    sort($ids);
    return $ids;
};

// DAO : chaque filtre, combinés, et toujours les droits (le signalement 5 n'est pas approuvé)
assert($ids($dao->findAll(true, null, ['categorie' => '1'])) === [1]);
assert($ids($dao->findAll(true, null, ['statut' => 'non_traite'])) === [2, 3, 5]);
assert($ids($dao->findAll(false, null, ['statut' => 'non_traite'])) === [2, 3]);
assert($ids($dao->findAll(false, 5, ['statut' => 'non_traite'])) === [2, 3, 5]);
assert($ids($dao->findAll(true, null, ['statut' => 'non_traite', 'categorie' => '3'])) === [3]);
assert(count($dao->findAll(true, null, ['du' => $aujourdhui, 'au' => $aujourdhui])) === 5); // jour de fin inclus
assert($dao->findAll(true, null, ['du' => $demain]) === [] && $dao->findAll(true, null, ['au' => $hier]) === []);

// HTTP : le tableau et la carte suivent les filtres et les droits du visiteur
[$code, , $corps] = req("$l&statut=non_traite");
assert($code === 200 && str_contains($corps, 'Lampadaire') && !str_contains($corps, 'Nid-de-poule') && !str_contains($corps, 'Haie'));
assert($points($corps) === [2, 3] && str_contains($corps, '<option value="non_traite" selected>'));
assert(str_contains($corps, '2 signalements correspondant aux filtres.'));
[, , $corps] = req("$l&categorie=2&du=$aujourdhui&au=$aujourdhui");
assert($points($corps) === [2] && str_contains($corps, '<option value="2" selected>'));

// valeurs refusées par le serveur : message sous le champ, filtre ignoré, rien d'injecté ni d'affiché brut
$tous = $points(req($l)[2]);
assert($tous === [1, 2, 3, 4]);
foreach (['statut' => "resolu' OR 1=1 -- ", 'categorie' => '1 OR 1=1', 'du' => '06/12/2026', 'au' => '<script>alert(1)</script>'] as $champ => $valeur) {
    [$code, , $corps] = req("$l&$champ=" . urlencode($valeur));
    assert($code === 200 && str_contains($corps, 'Format invalide.') && $points($corps) === $tous, $champ);
    assert(!str_contains($corps, '<script>alert(1)</script>'));
}
[, , $corps] = req("$l&du=2026-02-31");
assert(str_contains($corps, 'Cette date n&#039;existe pas.') && $points($corps) === $tous);
[, , $corps] = req("$l&du=$aujourdhui&au=$hier");
assert(str_contains($corps, 'La date de fin doit être après la date de début.') && $points($corps) === $tous);
[, , $corps] = req("$l&statut=resolu&au=$hier&du=$aujourdhui"); // le filtre valide reste appliqué
assert($points($corps) === [4]);

// historique du jeu de test, dans l'ordre
$historique = fn(int $s) => array_map(fn($h) => $h->getLibelle(), (new HistoriqueDao())->findBySignalement($s));
assert($historique(1) === ['Mission : Attribuée', 'Signalement : En cours', 'Mission : En cours']);
$h4 = $historique(4);
assert(count($h4) === 5 && end($h4) === 'Signalement : Résolu' && $historique(2) === []);

// détail : historique pour tous, le nom de l'auteur seulement pour les services municipaux
$detail = "$base?controleur=signalement&methode=afficher&id=";
[, , $corps] = req("{$detail}1");
assert(str_contains($corps, 'Mission : En cours') && !str_contains($corps, 'par Paul Durand'));
assert(str_contains(req("{$detail}2")[2], 'Aucun changement de statut'));

// chaque changement écrit sa ligne, avec son auteur : attribuer, passer en cours, réattribuer, annuler
$m = "$base?controleur=mission&methode=";
$dernier = function (int $s): Historique { $h = (new HistoriqueDao())->findBySignalement($s); return end($h); };
connecter('direction@urbainpact.fr');
req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => '2']);
assert($historique(2) === ['Mission : Attribuée', 'Signalement : En cours']);
$mission = (new MissionDao())->findActive(2);
deconnecter();
connecter('agent.lumiere@urbainpact.fr');
req("{$m}changerStatut&id={$mission->getId()}", ['csrf' => jeton(), 'statut' => 'en_cours']);
assert($dernier(2)->getLibelle() === 'Mission : En cours' && $dernier(2)->getUtilisateurId() === 3 && count($historique(2)) === 3);
deconnecter();
connecter('direction@urbainpact.fr');
req("{$m}modifier&id={$mission->getId()}", ['csrf' => jeton(), 'equipe_id' => '2']); // repart à « attribuée »
assert($dernier(2)->getLibelle() === 'Mission : Attribuée' && $dernier(2)->getUtilisateurId() === 1 && count($historique(2)) === 4);
assert(str_contains(req("{$detail}2")[2], 'par Maite Etxeberri'));
// changement refusé (la mission n'est plus « en cours ») : ni statut ni ligne d'historique
$mission->setStatut('cloturee');
assert(!(new MissionDao())->changerStatut($mission, 'en_cours', 3) && count($historique(2)) === 4);
req("{$m}supprimer&id={$mission->getId()}", ['csrf' => jeton()]);
assert($dernier(2)->getLibelle() === 'Signalement : Non traité' && count($historique(2)) === 5);
deconnecter();

// remise en état : le signalement 2 est redevenu non traité, sans mission ; on efface son historique
$pdo->exec('DELETE FROM historique WHERE signalement_id = 2');
assert($dao->findById(2)->getStatut() === 'non_traite' && (new MissionDao())->findBySignalement(2) === null);
echo "OK\n";
