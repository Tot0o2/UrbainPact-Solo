<?php
/**
 * @file controller_vote.class.php
 * @brief Vote +1 / -1 des citoyens sur les signalements.
 *
 * Droits : seul un citoyen vote (ni agent, ni direction), sur un signalement qu'il peut voir
 * et dont il n'est pas l'auteur. Un vote par citoyen et par signalement : voter autrement le
 * change, revoter pareil le retire.
 */
/** Vote +1 / -1 des citoyens sur les signalements. */
class ControllerVote extends Controller
{
    /** Règle de validation côté serveur : la valeur vaut 1 ou -1. */
    private const REGLES = ['valeur' => ['obligatoire' => true, 'format' => '/^-?1$/']];

    /** Vote sur le signalement id de l'URL (POST valeur + jeton anti-CSRF), puis revient à son détail. */
    public function voter(): void
    {
        $u = $this->exigerRole('citoyen');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=signalement&methode=lister');
        }
        $this->verifierCsrf();
        $s = (new SignalementDao())->findById((int) ($this->get['id'] ?? 0));
        if (!$s || !$s->estVisiblePar($u)) {
            throw new Exception("Ce signalement n'existe pas.", 404);
        }
        if ($s->getUtilisateurId() === $u['id']) {
            throw new Exception('Vous ne pouvez pas voter pour votre propre signalement.', 403);
        }
        $validator = new Validator(self::REGLES);
        if (!$validator->valider($this->post)) {
            throw new Exception('Vote invalide : ' . $validator->getMessagesErreurs()['valeur'], 400);
        }
        $valeur = (int) $this->post['valeur'];
        $dao = new VoteDao();
        if ($dao->find($u['id'], $s->getId())?->getValeur() === $valeur) {
            $dao->delete($u['id'], $s->getId());
        } else {
            $dao->enregistrer(new Vote(valeur: $valeur, utilisateurId: $u['id'], signalementId: $s->getId()));
        }
        $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
    }
}
