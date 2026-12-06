<?php
/**
 * @file controller_mission.class.php
 * @brief Missions, réservées à la direction : attribuer un signalement à une équipe compétente,
 * lister les missions, réattribuer ou annuler une mission non clôturée.
 *
 * Attribuer passe le signalement « en cours », annuler le remet « non traité ».
 * Le suivi de la mission par les agents (en cours, clôturée) n'est pas fait ici.
 */
class ControllerMission extends Controller
{
    /** Règles de validation côté serveur du formulaire (voir Validator). */
    private const REGLES = ['equipe_id' => ['obligatoire' => true, 'format' => '/^\d+$/']];

    /** Liste de toutes les missions, en tableau DataTables. */
    public function lister(): void
    {
        $this->exigerRole('direction');
        echo $this->twig->render('mission/lister.html.twig', ['missions' => (new MissionDao())->findAll()]);
    }

    /** Attribue le signalement dont l'id est dans l'URL : approuvé, non traité et sans mission. */
    public function creer(): void
    {
        $u = $this->exigerRole('direction');
        $s = $this->chargerSignalement((int) ($this->get['id'] ?? 0));
        if (!$s->isApprouve() || $s->getStatut() !== 'non_traite') {
            throw new Exception('Seul un signalement approuvé et non traité peut être attribué.', 400);
        }
        $this->formulaire(new Mission(signalementId: $s->getId(), utilisateurId: $u['id']), $s);
    }

    /** Réattribue à une autre équipe la mission dont l'id est dans l'URL, si elle n'est pas clôturée. */
    public function modifier(): void
    {
        $u = $this->exigerRole('direction');
        $m = $this->chargerActive();
        $m->setUtilisateurId($u['id']);
        $this->formulaire($m, $this->chargerSignalement($m->getSignalementId()));
    }

    /** Annule une mission non clôturée (POST avec jeton anti-CSRF) ; le signalement redevient non traité. */
    public function supprimer(): void
    {
        $this->exigerRole('direction');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=mission&methode=lister');
        }
        $this->verifierCsrf();
        $m = $this->chargerActive();
        if (!(new MissionDao())->delete($m)) {
            throw new Exception('Cette mission vient d\'être clôturée : elle ne peut plus être annulée.', 400);
        }
        $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $m->getSignalementId());
    }

    /**
     * Affiche le formulaire de choix de l'équipe ; s'il est envoyé et valide, enregistre la mission
     * et revient au signalement. Seules les équipes compétentes pour sa catégorie sont proposées et acceptées.
     */
    private function formulaire(Mission $m, Signalement $s): void
    {
        $equipes = (new EquipeDao())->findByCompetence($s->getCategorie()->getId());
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $erreurs = $this->traiterFormulaire($m, $equipes);
            if ($erreurs === []) {
                $dao = new MissionDao();
                if ($m->getId()) {
                    $dao->update($m);
                } elseif (!$dao->insert($m)) {
                    throw new Exception('Ce signalement vient d\'être attribué.', 400);
                }
                $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
            }
        }
        echo $this->twig->render('mission/formulaire.html.twig', ['m' => $m, 's' => $s, 'equipes' => $equipes, 'erreurs' => $erreurs]);
    }

    /**
     * Valide l'équipe envoyée et la met dans $m.
     * @param Equipe[] $equipes équipes compétentes pour la catégorie du signalement
     * @return array erreurs par champ (vide si tout est valide)
     */
    private function traiterFormulaire(Mission $m, array $equipes): array
    {
        $d = ['equipe_id' => trim((string) ($this->post['equipe_id'] ?? ''))];
        $validator = new Validator(self::REGLES);
        $validator->valider($d);
        // une équipe absente de la liste (formulaire trafiqué, ou compétence retirée entre-temps) est refusée
        $choisie = array_values(array_filter($equipes, fn($e) => $e->getId() === (int) $d['equipe_id']))[0] ?? null;
        if (!$validator->getMessagesErreurs() && $choisie) {
            $m->setEquipe($choisie);
            return [];
        }
        return ['equipe_id' => 'Choisissez une équipe de la liste : seules les équipes compétentes pour cette catégorie peuvent être choisies.'];
    }

    /** @throws Exception (404) si le signalement n'existe pas */
    private function chargerSignalement(int $id): Signalement
    {
        $s = (new SignalementDao())->findById($id);
        if (!$s) {
            throw new Exception("Ce signalement n'existe pas.", 404);
        }
        return $s;
    }

    /**
     * @return Mission la mission dont l'id est dans l'URL
     * @throws Exception (404) si elle n'existe pas, (400) si elle est clôturée
     */
    private function chargerActive(): Mission
    {
        $m = (new MissionDao())->findById((int) ($this->get['id'] ?? 0));
        if (!$m) {
            throw new Exception("Cette mission n'existe pas.", 404);
        }
        if (!$m->estActive()) {
            throw new Exception('Cette mission est clôturée : elle ne peut plus être modifiée.', 400);
        }
        return $m;
    }
}
