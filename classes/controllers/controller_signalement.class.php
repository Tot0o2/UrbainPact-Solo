<?php
/**
 * @file controller_signalement.class.php
 * @brief CRUD des signalements : lister, afficher, créer, modifier, supprimer.
 *
 * Droits : tout le monde voit les signalements approuvés ; l'auteur voit aussi les siens,
 * la direction et les agents voient tout. Seul un citoyen crée. L'auteur modifie ou supprime
 * le sien tant qu'il n'est pas pris en charge (non traité) ; la direction modifie, approuve
 * et supprime n'importe lequel.
 */
/** CRUD des signalements : lister, afficher, créer, modifier, supprimer. */
class ControllerSignalement extends Controller
{
    /** Règles des filtres de la liste (formulaire GET), tous facultatifs. */
    private const REGLES_FILTRES = [
        'categorie' => ['format' => '/^\d+$/'],
        'statut' => ['format' => '/^(non_traite|en_cours|resolu)$/'],
        'du' => ['format' => '/^\d{4}-\d{2}-\d{2}$/'],
        'au' => ['format' => '/^\d{4}-\d{2}-\d{2}$/'],
    ];

    /**
     * Liste des signalements visibles par l'utilisateur, en tableau DataTables et sur la carte,
     * filtrée par catégorie, statut et période de création. Un filtre invalide est ignoré et signalé sous son champ.
     */
    public function lister(): void
    {
        $f = [];
        foreach (array_keys(self::REGLES_FILTRES) as $champ) {
            $f[$champ] = trim((string) ($this->get[$champ] ?? ''));
        }
        $validator = new Validator(self::REGLES_FILTRES);
        $validator->valider($f);
        $erreurs = $validator->getMessagesErreurs();
        foreach (['du', 'au'] as $champ) {
            // le format laisse passer 2026-02-31 : la date doit aussi exister
            $date = DateTime::createFromFormat('!Y-m-d', $f[$champ]);
            if ($f[$champ] !== '' && !isset($erreurs[$champ]) && (!$date || $date->format('Y-m-d') !== $f[$champ])) {
                $erreurs[$champ] = "Cette date n'existe pas.";
            }
        }
        if (!$erreurs && $f['du'] !== '' && $f['au'] !== '' && $f['du'] > $f['au']) {
            $erreurs['au'] = 'La date de fin doit être après la date de début.';
        }
        $filtres = array_diff_key(array_filter($f, fn($v) => $v !== ''), $erreurs);
        $u = $_SESSION['utilisateur'] ?? null;
        echo $this->twig->render('signalement/lister.html.twig', [
            'signalements' => (new SignalementDao())->findAll($u && $u['role'] !== 'citoyen', $u['id'] ?? null, $filtres),
            'categories' => (new CategorieDao())->findAll(), 'choix' => $f, 'erreurs' => $erreurs, 'filtre' => $filtres !== [],
        ]);
    }

    /** Détail d'un signalement, avec sa mission (en cours ou clôturée), l'historique de ses statuts et le vote de l'utilisateur connecté s'il en a un. */
    public function afficher(): void
    {
        $s = $this->chargerVisible();
        $u = $_SESSION['utilisateur'] ?? null;
        echo $this->twig->render('signalement/afficher.html.twig', [
            's' => $s, 'modifiable' => $s->estModifiablePar($u),
            'photos' => (new PhotoDao())->findBySignalement($s->getId()),
            'mission' => (new MissionDao())->findBySignalement($s->getId()),
            'historique' => (new HistoriqueDao())->findBySignalement($s->getId()),
            'monVote' => $u ? (new VoteDao())->find($u['id'], $s->getId())?->getValeur() : null,
        ]);
    }

    /** Formulaire de création, réservé aux citoyens ; enregistre puis affiche le signalement. */
    public function creer(): void
    {
        $u = $this->exigerRole('citoyen');
        $s = new Signalement(utilisateurId: $u['id']);
        $erreurs = $this->traiterFormulaire($s, false);
        if ($erreurs === []) {
            (new SignalementDao())->insert($s);
            $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
        }
        $this->afficherFormulaire($s, $erreurs ?? [], false);
    }

    /** Formulaire de modification, pour l'auteur (signalement non traité) ou la direction. */
    public function modifier(): void
    {
        $u = $this->exigerRole();
        $s = $this->chargerVisible();
        $this->exigerModifiable($u, $s);
        $moderation = $u['role'] === 'direction';
        $erreurs = $this->traiterFormulaire($s, $moderation);
        if ($erreurs === []) {
            (new SignalementDao())->update($s);
            $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
        }
        $this->afficherFormulaire($s, $erreurs ?? [], $moderation);
    }

    /** Supprime un signalement (POST avec jeton anti-CSRF), mêmes droits que la modification. */
    public function supprimer(): void
    {
        $u = $this->exigerRole();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=signalement&methode=lister');
        }
        $this->verifierCsrf();
        $s = $this->chargerVisible();
        $this->exigerModifiable($u, $s);
        $photos = (new PhotoDao())->findBySignalement($s->getId());
        (new SignalementDao())->delete($s->getId()); // les lignes photo partent en cascade
        foreach ($photos as $p) {
            @unlink($p->getFichier()); // fichier déjà absent : rien à faire
        }
        $this->rediriger('index.php?controleur=signalement&methode=lister');
    }

    /** Nombre décimal à 6 décimales au plus (l'attribut pattern n'existe pas sur les champs type="number"). */
    private const FORMAT_DECIMAL = '/^-?\d{1,3}(\.\d{1,6})?$/';

    /** Règles de validation côté serveur du formulaire (voir Validator). */
    private const REGLES = [
        'titre' => ['obligatoire' => true, 'longueur_min' => 5, 'longueur_max' => 150],
        'description' => ['obligatoire' => true, 'longueur_min' => 10, 'longueur_max' => 2000],
        'categorie_id' => ['obligatoire' => true, 'format' => '/^\d+$/'],
        'latitude' => ['obligatoire' => true, 'format' => self::FORMAT_DECIMAL, 'valeur_min' => -90, 'valeur_max' => 90],
        'longitude' => ['obligatoire' => true, 'format' => self::FORMAT_DECIMAL, 'valeur_min' => -180, 'valeur_max' => 180],
    ];

    /**
     * Si le formulaire est envoyé : vérifie le jeton, copie les champs dans $s et les valide.
     * @param Signalement $s signalement créé ou modifié
     * @param bool $moderation true si la case « approuvé » est lue (direction)
     * @return array|null null si rien n'est envoyé, sinon les erreurs par champ (vide si tout est valide)
     */
    private function traiterFormulaire(Signalement $s, bool $moderation): ?array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return null;
        }
        $this->verifierCsrf();
        $d = [];
        foreach (array_keys(self::REGLES) as $champ) {
            $d[$champ] = trim((string) ($this->post[$champ] ?? ''));
        }
        $validator = new Validator(self::REGLES);
        $validator->valider($d);
        $erreurs = $validator->getMessagesErreurs();
        $categorie = isset($erreurs['categorie_id']) ? null : (new CategorieDao())->findById((int) $d['categorie_id']);
        if (!$categorie) {
            $erreurs['categorie_id'] ??= 'Choisissez une catégorie de la liste.';
        }
        $s->setTitre($d['titre']);
        $s->setDescription($d['description']);
        $s->setLatitude($d['latitude']);
        $s->setLongitude($d['longitude']);
        if ($categorie) {
            $s->setCategorie($categorie);
        }
        // un texte modifié par son auteur repasse par la modération avant d'être de nouveau public
        $s->setApprouve($moderation && isset($this->post['approuve']));
        return $erreurs;
    }

    /** Affiche le formulaire de création ou de modification. */
    private function afficherFormulaire(Signalement $s, array $erreurs, bool $moderation): void
    {
        echo $this->twig->render('signalement/formulaire.html.twig', [
            's' => $s, 'erreurs' => $erreurs, 'moderation' => $moderation,
            'categories' => (new CategorieDao())->findAll(),
        ]);
    }

    /**
     * @return Signalement le signalement dont l'id est dans l'URL, s'il est visible par l'utilisateur
     * @throws Exception (404) s'il n'existe pas ou n'est pas visible, pour ne pas révéler les signalements en attente
     */
    private function chargerVisible(): Signalement
    {
        $s = (new SignalementDao())->findById((int) ($this->get['id'] ?? 0));
        if (!$s || !$s->estVisiblePar($_SESSION['utilisateur'] ?? null)) {
            throw new Exception("Ce signalement n'existe pas.", 404);
        }
        return $s;
    }

    /** @throws Exception code 403 si $u ne peut pas modifier $s */
    private function exigerModifiable(array $u, Signalement $s): void
    {
        if (!$s->estModifiablePar($u)) {
            throw new Exception('Seul son auteur, tant que le signalement est non traité, ou la direction peut le modifier.', 403);
        }
    }
}
