<?php
/**
 * @file test_suivi.php
 * @brief Teste le suivi des missions par les agents (page « Mes missions », changement de statut),
 * la mise à jour du signalement, les droits, la validation, et ce que voit le citoyen, via HTTP.
 * Lancer le site (php -S localhost:8000), puis : php -d zend.assertions=1 tests/test_suivi.php [url]
 * Clôture la mission 1 et en crée une sur le signalement 2, puis remet la base dans son état de départ.
 */
require_once __DIR__ . '/../include.php';
require_once __DIR__ . '/http.php';

$m = "$base?controleur=mission&methode=";
$pdo = Bd::getInstance()->getConnexion();
$dao = new MissionDao();
$signalement = fn(int $s) => (new SignalementDao())->findById($s);
$changer = fn(int $id, string $statut) => req("{$m}changerStatut&id=$id", ['csrf' => jeton(), 'statut' => $statut]);
$retour = 'index.php?controleur=mission&methode=mesMissions';

// DAO : équipe d'un agent, missions d'une équipe (à faire d'abord), mission d'un signalement même clôturée
assert((new EquipeDao())->findIdByAgent(2) === 1 && (new EquipeDao())->findIdByAgent(1) === null);
assert(array_map(fn($x) => $x->getId(), $dao->findByEquipe(1)) === [1, 2] && $dao->findByEquipe(2) === []);
assert($dao->findBySignalement(4)->getStatut() === 'cloturee' && $dao->findBySignalement(2) === null);
assert($dao->findById(1)->statutSuivant() === 'cloturee' && $dao->findById(2)->statutSuivant() === null);

// visiteur envoyé vers la connexion ; citoyen et direction refusés
assert(req("{$m}mesMissions")[1] === 'index.php?controleur=utilisateur&methode=connexion');
foreach (['lea.martin@exemple.fr', 'direction@urbainpact.fr'] as $email) {
    connecter($email);
    assert(req("{$m}mesMissions")[0] === 403 && $changer(1, 'cloturee')[0] === 403 && $dao->findById(1)->getStatut() === 'en_cours');
    deconnecter();
}

// un agent d'une autre équipe ne voit pas la mission et ne peut pas la changer
connecter('agent.lumiere@urbainpact.fr');
[$code, , $corps] = req("{$m}mesMissions");
assert($code === 200 && str_contains($corps, 'Équipe Lumière') && !str_contains($corps, 'Nid-de-poule'));
assert($changer(1, 'cloturee')[0] === 403 && $dao->findById(1)->getStatut() === 'en_cours');
deconnecter();

connecter('agent.voirie@urbainpact.fr');
[$code, , $corps] = req("{$m}mesMissions");
assert($code === 200 && str_contains($corps, 'methode=mesMissions"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Mes missions') && str_contains($corps, 'Nid-de-poule'));
assert(str_contains($corps, 'Banc cassé') && substr_count($corps, 'name="statut" value="cloturee"') === 1); // la clôturée n'a pas de bouton

// GET ignoré, sans jeton refusé, statut invalide ou pas le suivant refusé, mission inexistante ou clôturée
assert(req("{$m}changerStatut&id=1")[1] === $retour);
assert(req("{$m}changerStatut&id=1", ['statut' => 'cloturee'])[0] === 403);
foreach (['attribuee', 'en_cours', 'resolu', '', "cloturee' OR 1=1"] as $statut) {
    assert($changer(1, $statut)[0] === 400, $statut);
}
assert($changer(999, 'cloturee')[0] === 404 && $changer(2, 'cloturee')[0] === 400);
assert($dao->findById(1)->getStatut() === 'en_cours' && $signalement(1)->getStatut() === 'en_cours');

// clôture : mission datée, signalement résolu, puis plus rien à changer
assert($changer(1, 'cloturee')[1] === $retour);
$mission = $dao->findById(1);
assert($mission->getStatut() === 'cloturee' && $mission->getDateCloture() !== null);
assert($signalement(1)->getStatut() === 'resolu' && $signalement(1)->getDateResolution() !== null);
assert($changer(1, 'cloturee')[0] === 400);
deconnecter();

// le citoyen auteur voit l'équipe et le statut sur le détail, et repère ses signalements dans la liste
connecter('lea.martin@exemple.fr');
$corps = req("$base?controleur=signalement&methode=afficher&id=1")[2];
assert(str_contains($corps, 'Confiée à <strong>Équipe Voirie Nord</strong>') && str_contains($corps, 'Clôturée le') && str_contains($corps, '>Résolu<'));
assert(substr_count(req("$base?controleur=signalement&methode=lister")[2], 'Le vôtre') === 2); // signalements 1 et 4
deconnecter();

// la direction ne peut plus réattribuer une mission clôturée
connecter('direction@urbainpact.fr');
assert(!str_contains(req("$base?controleur=signalement&methode=afficher&id=1")[2], 'Réattribuer'));
req("{$m}creer&id=2", ['csrf' => jeton(), 'equipe_id' => '2']);
deconnecter();

// nouvelle mission : attribuée → clôturée refusé (pas d'étape sautée), puis en cours sans changer le signalement
$id = $dao->findActive(2)->getId();
connecter('agent.lumiere@urbainpact.fr');
assert(str_contains(req("{$m}mesMissions")[2], '>Commencer<'));
assert($changer($id, 'cloturee')[0] === 400 && $changer($id, 'en_cours')[1] === $retour);
assert($dao->findById($id)->getStatut() === 'en_cours' && $dao->findById($id)->getDateCloture() === null && $signalement(2)->getStatut() === 'en_cours');
deconnecter();

// DAO : un changement depuis un statut périmé (deux onglets) n'écrit rien
$mission = $dao->findById($id);
$mission->setStatut('en_cours');
assert(!$dao->changerStatut($mission, 'attribuee', 2) && $dao->findById($id)->getStatut() === 'en_cours');

// remise en état
$pdo->exec("DELETE FROM mission WHERE id = $id");
$pdo->exec("UPDATE signalement SET statut = 'non_traite' WHERE id = 2");
$pdo->exec("UPDATE mission SET statut = 'en_cours', date_cloture = NULL WHERE id = 1");
$pdo->exec("UPDATE signalement SET statut = 'en_cours', date_resolution = NULL WHERE id = 1");

echo "OK\n";
