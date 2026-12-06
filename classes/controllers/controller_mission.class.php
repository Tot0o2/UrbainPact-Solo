<?php
/**
 * @file controller_mission.class.php
 * @brief Missions. La direction attribue un signalement à une équipe compétente, liste les missions,
 * réattribue ou annule une mission non clôturée. Les agents suivent les missions de leur équipe
 * (page « Mes missions ») et les font avancer : attribuée → en cours → clôturée.
 *
 * Attribuer passe le signalement « en cours », annuler le remet « non traité », clôturer le passe « résolu ».
 */
/** Missions. La direction attribue un signalement à une équipe compétente, liste les missions, */
class ControllerMission extends Controller
{
    /** Règles de validation côté serveur du formulaire (voir Validator). */
    private const REGLES = ['equipe_id' => ['obligatoire' => true, 'format' => '/^\d+$/']];
    /** Règles du formulaire de changement de statut : un statut que les agents peuvent donner. */
    private const REGLES_STATUT = ['statut' => ['obligatoire' => true, 'format' => '/^(en_cours|cloturee)$/']];

    /** Liste de toutes les missions, en tableau DataTables. */
    public function lister(): void
    {
        $this->exigerRole('direction');
        echo $this->twig->render('mission/lister.html.twig', ['missions' => (new MissionDao())->findAll()]);
    }

    /** Missions de l'équipe de l'agent connecté, avec le bouton pour passer chacune à l'étape suivante. */
    public function mesMissions(): void
    {
        $u = $this->exigerRole('agent');
        $equipeId = (new EquipeDao())->findIdByAgent($u['id']);
        echo $this->twig->render('mission/mes_missions.html.twig', [
            'equipe' => $equipeId ? (new EquipeDao())->findById($equipeId) : null,
            'missions' => $equipeId ? (new MissionDao())->findByEquipe($equipeId) : [],
        ]);
    }

    /**
     * Fait passer la mission dont l'id est dans l'URL au statut envoyé (POST avec jeton anti-CSRF).
     * Réservé aux agents de l'équipe de la mission ; seul le statut suivant (Mission::SUIVANT) est accepté.
     * @throws Exception (403) agent d'une autre équipe, (404) mission inexistante, (400) statut refusé
     */
    public function changerStatut(): void
    {
        $u = $this->exigerRole('agent');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=mission&methode=mesMissions');
        }
        $this->verifierCsrf();
        $m = (new MissionDao())->findById((int) ($this->get['id'] ?? 0));
        if (!$m) {
            throw new Exception("Cette mission n'existe pas.", 404);
        }
        if ($m->getEquipe()->getId() !== (new EquipeDao())->findIdByAgent($u['id'])) {
            throw new Exception('Accès refusé : seule l\'équipe chargée de cette mission peut changer son statut.', 403);
        }
        $d = ['statut' => (string) ($this->post['statut'] ?? '')];
        $validator = new Validator(self::REGLES_STATUT);
        $validator->valider($d);
        $ancien = $m->getStatut();
        if ($validator->getMessagesErreurs() || $d['statut'] !== $m->statutSuivant()) {
            throw new Exception('Statut refusé : une mission « ' . Mission::STATUTS[$ancien] . ' » ne peut passer qu\'à l\'étape suivante.', 400);
        }
        $m->setStatut($d['statut']);
        if (!(new MissionDao())->changerStatut($m, $ancien, $u['id'])) {
            throw new Exception('Cette mission vient d\'être modifiée par quelqu\'un d\'autre : rechargez la page.', 400);
        }
        $this->rediriger('index.php?controleur=mission&methode=mesMissions');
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
        $u = $this->exigerRole('direction');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=mission&methode=lister');
        }
        $this->verifierCsrf();
        $m = $this->chargerActive();
        if (!(new MissionDao())->delete($m, $u['id'])) {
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
     * @param Mission $m mission créée ou modifiée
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
