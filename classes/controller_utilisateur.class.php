<?php
/**
 * @file controller_utilisateur.class.php
 * @brief Connexion, déconnexion, inscription et liste des utilisateurs.
 */
class ControllerUtilisateur extends Controller
{
    /** Affiche le formulaire de connexion, ou vérifie l'email et le mot de passe envoyés. */
    public function connexion(): void
    {
        $email = '';
        $erreur = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            $email = trim((string) ($this->post['email'] ?? ''));
            $u = (new UtilisateurDao())->findByEmail($email);
            if ($u && password_verify((string) ($this->post['mot_de_passe'] ?? ''), $u->getMotDePasse())) {
                $this->connecter($u);
            }
            // même message dans les deux cas pour ne pas révéler quels emails sont inscrits
            $erreur = 'Email ou mot de passe incorrect.';
        }
        echo $this->twig->render('connexion.html.twig', ['email' => $email, 'erreur' => $erreur]);
    }

    /** Déconnecte l'utilisateur (POST uniquement, avec jeton anti-CSRF). */
    public function deconnexion(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php');
        }
        $this->verifierCsrf();
        $_SESSION = [];
        session_destroy();
        $this->rediriger('index.php');
    }

    /** Affiche le formulaire d'inscription d'un citoyen, ou crée son compte puis le connecte. */
    public function inscription(): void
    {
        $donnees = ['nom' => '', 'prenom' => '', 'email' => '', 'ville' => ''];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifierCsrf();
            foreach ($donnees as $champ => $_) {
                $donnees[$champ] = trim((string) ($this->post[$champ] ?? ''));
            }
            $mdp = (string) ($this->post['mot_de_passe'] ?? '');
            $erreurs = $this->validerInscription($donnees, $mdp, (string) ($this->post['confirmation'] ?? ''));
            if (!$erreurs) {
                // le rôle n'est jamais lu dans le formulaire : une inscription crée toujours un citoyen
                $u = new Utilisateur(null, $donnees['nom'], $donnees['prenom'], $donnees['email'],
                    password_hash($mdp, PASSWORD_DEFAULT), $donnees['ville'], 'citoyen');
                (new UtilisateurDao())->insert($u);
                $this->connecter($u);
            }
        }
        echo $this->twig->render('inscription.html.twig', ['donnees' => $donnees, 'erreurs' => $erreurs]);
    }

    /** Liste des utilisateurs, réservée à la direction. */
    public function lister(): void
    {
        $this->exigerRole('direction');
        echo $this->twig->render('utilisateur_lister.html.twig', ['utilisateurs' => (new UtilisateurDao())->findAll()]);
    }

    /**
     * Validation côté serveur du formulaire d'inscription.
     * @param array $d champs texte déjà nettoyés (nom, prenom, email, ville)
     * @return array messages d'erreur indexés par nom de champ ; vide si tout est valide
     */
    private function validerInscription(array $d, string $mdp, string $confirmation): array
    {
        $erreurs = [];
        foreach (['nom' => 80, 'prenom' => 80, 'ville' => 100] as $champ => $max) {
            if ($d[$champ] === '' || mb_strlen($d[$champ]) > $max) {
                $erreurs[$champ] = "Obligatoire, $max caractères au maximum.";
            }
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 180) {
            $erreurs['email'] = 'Adresse email invalide.';
        } elseif ((new UtilisateurDao())->findByEmail($d['email'])) {
            $erreurs['email'] = 'Cette adresse email est déjà utilisée.';
        }
        if (mb_strlen($mdp) < 8) {
            $erreurs['mot_de_passe'] = 'Au moins 8 caractères.';
        }
        if ($mdp !== $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        return $erreurs;
    }

    /** Ouvre la session de l'utilisateur et le renvoie à l'accueil. */
    private function connecter(Utilisateur $u): never
    {
        // nouvel identifiant de session à la connexion, contre la fixation de session
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id' => $u->getId(), 'prenom' => $u->getPrenom(), 'nom' => $u->getNom(), 'role' => $u->getRole(),
        ];
        $this->rediriger('index.php');
    }
}
