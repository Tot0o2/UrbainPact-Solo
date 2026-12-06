<?php
/**
 * @file controller_equipe.class.php
 * @brief CRUD des équipes municipales, réservé à la direction : nom, service, compétences (N-N) et agents (1-N).
 */
/** CRUD des équipes municipales, réservé à la direction : nom, service, compétences (N-N) et agents (1-N). */
class ControllerEquipe extends Controller
{
    /** Règles de validation côté serveur des champs texte (voir Validator). */
    private const REGLES = [
        'nom' => ['obligatoire' => true, 'longueur_min' => 3, 'longueur_max' => 100],
        'service' => ['obligatoire' => true, 'longueur_min' => 2, 'longueur_max' => 100],
    ];

    /** Liste des équipes avec leurs compétences et leurs agents, en tableau DataTables. */
    public function lister(): void
    {
        $this->exigerRole('direction');
        echo $this->twig->render('equipe/lister.html.twig', ['equipes' => (new EquipeDao())->findAll()]);
    }

    /** Détail d'une équipe : service, compétences et agents. */
    public function afficher(): void
    {
        $this->exigerRole('direction');
        echo $this->twig->render('equipe/afficher.html.twig', ['e' => $this->charger()]);
    }

    /** Formulaire de création ; enregistre puis revient à la liste. */
    public function creer(): void
    {
        $this->exigerRole('direction');
        $this->formulaire(new Equipe());
    }

    /** Formulaire de modification de l'équipe dont l'id est dans l'URL. */
    public function modifier(): void
    {
        $this->exigerRole('direction');
        $this->formulaire($this->charger());
    }

    /**
     * @return Equipe l'équipe dont l'id est dans l'URL
     * @throws Exception (404) si elle n'existe pas
     */
    private function charger(): Equipe
    {
        $e = (new EquipeDao())->findById((int) ($this->get['id'] ?? 0));
        if (!$e) {
            throw new Exception("Cette équipe n'existe pas.", 404);
        }
        return $e;
    }

    /** Supprime une équipe (POST avec jeton anti-CSRF), sauf si des missions lui sont attribuées. */
    public function supprimer(): void
    {
        $this->exigerRole('direction');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=equipe&methode=lister');
        }
        $this->verifierCsrf();
        if (!(new EquipeDao())->delete((int) ($this->get['id'] ?? 0))) {
            throw new Exception('Des missions sont attribuées à cette équipe : elle ne peut pas être supprimée.', 400);
        }
        $this->rediriger('index.php?controleur=equipe&methode=lister');
    }

    /** Affiche le formulaire ; s'il est envoyé et valide, enregistre l'équipe et revient à la liste. */
    private function formulaire(Equipe $e): void
    {
        $categories = (new CategorieDao())->findAll();
        $agents = (new UtilisateurDao())->findByRole('agent');
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $erreurs = $this->traiterFormulaire($e, $categories, $agents);
            if ($erreurs === []) {
                $dao = new EquipeDao();
                $e->getId() ? $dao->update($e) : $dao->insert($e);
                $this->rediriger('index.php?controleur=equipe&methode=lister');
            }
        }
        echo $this->twig->render('equipe/formulaire.html.twig', [
            'e' => $e, 'erreurs' => $erreurs, 'categories' => $categories, 'agents' => $agents,
            'equipesDesAgents' => (new EquipeDao())->equipesDesAgents(),
            'categoriesChoisies' => array_map(fn($c) => $c->getId(), $e->getCategories()),
            'agentsChoisis' => array_map(fn($a) => $a->getId(), $e->getAgents()),
        ]);
    }

    /**
     * Copie les champs envoyés dans $e et les valide.
     * @param Equipe $e équipe créée ou modifiée
     * @param Categorie[] $categories catégories existantes
     * @param Utilisateur[] $agents utilisateurs de rôle agent
     * @return array erreurs par champ (vide si tout est valide)
     */
    private function traiterFormulaire(Equipe $e, array $categories, array $agents): array
    {
        $d = ['nom' => trim((string) ($this->post['nom'] ?? '')), 'service' => trim((string) ($this->post['service'] ?? ''))];
        $validator = new Validator(self::REGLES);
        $validator->valider($d);
        $erreurs = $validator->getMessagesErreurs();
        if (!isset($erreurs['nom']) && (new EquipeDao())->nomPris($d['nom'], $e->getId())) {
            $erreurs['nom'] = 'Une autre équipe porte déjà ce nom.';
        }
        $e->setNom($d['nom']);
        $e->setService($d['service']);

        $choix = $this->choisir('categories', $categories);
        if ($choix === null || $choix === []) {
            $erreurs['categories'] = 'Choisissez au moins une compétence dans la liste.';
        }
        $e->setCategories($choix ?? []);
        $choix = $this->choisir('agents', $agents);
        if ($choix === null) {
            $erreurs['agents'] = 'Choisissez les agents dans la liste.';
        }
        $e->setAgents($choix ?? []);
        return $erreurs;
    }

    /**
     * Lit une liste d'ids envoyée par le formulaire (name="xxx[]") et la remplace par les objets correspondants.
     * @param string $champ nom du champ du formulaire (sans [])
     * @param array $permis objets autorisés (ayant getId())
     * @return array|null les objets choisis, ou null si un id envoyé n'est pas dans $permis (formulaire trafiqué)
     */
    private function choisir(string $champ, array $permis): ?array
    {
        $ids = $this->post[$champ] ?? [];
        if (!is_array($ids)) {
            return null;
        }
        $parId = [];
        foreach ($permis as $o) {
            $parId[$o->getId()] = $o;
        }
        $choisis = [];
        foreach ($ids as $id) {
            // comparaison en texte : « 1abc » ou « 1.0 » ne passent pas pour 1
            $o = is_string($id) && ctype_digit($id) ? ($parId[(int) $id] ?? null) : null;
            if (!$o) {
                return null;
            }
            $choisis[$o->getId()] = $o; // un id envoyé deux fois ne compte qu'une fois
        }
        return array_values($choisis);
    }
}
