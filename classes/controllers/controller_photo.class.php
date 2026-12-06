<?php
/**
 * @file controller_photo.class.php
 * @brief Photos d'un signalement : ajouter, voir, supprimer.
 *
 * Droits : celui qui peut voir le signalement voit ses photos ; celui qui peut le modifier
 * (l'auteur tant qu'il est non traité, ou la direction) ajoute et supprime ses photos.
 */
/** Photos d'un signalement : ajouter, voir, supprimer. */
class ControllerPhoto extends Controller
{
    /** Envoie une photo (POST multipart + jeton anti-CSRF) sur le signalement id de l'URL. */
    public function ajouter(): void
    {
        $u = $this->exigerRole();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=signalement&methode=lister');
        }
        $this->verifierCsrf();
        $s = $this->chargerSignalement((int) ($this->get['id'] ?? 0));
        $this->exigerModifiable($u, $s);
        $dao = new PhotoDao();
        $photos = $dao->findBySignalement($s->getId());

        $validator = new Validator(['photo' => [
            'obligatoire' => true, 'taille_max' => Photo::TAILLE_MAX, 'types_mime' => array_keys(Photo::TYPES),
        ]]);
        $validator->valider($_FILES);
        $erreur = $validator->getMessagesErreurs()['photo'] ?? null;
        if (!$erreur && count($photos) >= Photo::MAX_PAR_SIGNALEMENT) {
            $erreur = Photo::MAX_PAR_SIGNALEMENT . ' photos au maximum par signalement.';
        }
        if (!$erreur) {
            $fichier = $_FILES['photo']['tmp_name'];
            $p = new Photo(chemin: Photo::nomAleatoire((new finfo(FILEINFO_MIME_TYPE))->file($fichier)), signalementId: $s->getId());
            // move_uploaded_file refuse tout fichier qui ne vient pas d'un envoi HTTP
            if (move_uploaded_file($fichier, $p->getFichier())) {
                try {
                    $dao->insert($p);
                } catch (PDOException $e) {
                    unlink($p->getFichier()); // pas de fichier sans ligne en base
                    throw $e;
                }
                $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
            }
            $erreur = "L'enregistrement de la photo a échoué, réessayez.";
        }
        http_response_code(400);
        echo $this->twig->render('signalement/afficher.html.twig', [
            's' => $s, 'modifiable' => true, 'photos' => $photos, 'erreurPhoto' => $erreur,
        ]);
    }

    /** Envoie le fichier de la photo id au navigateur, si son signalement est visible par l'utilisateur. */
    public function voir(): void
    {
        $p = (new PhotoDao())->findById((int) ($this->get['id'] ?? 0));
        $this->chargerSignalement($p?->getSignalementId() ?? 0);
        if (!is_file($p->getFichier())) {
            throw new Exception("Cette photo n'existe pas.", 404);
        }
        header('Content-Type: ' . $p->getTypeMime());
        // le navigateur ne doit ni deviner un autre type ni exécuter quoi que ce soit dans le fichier
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'");
        header('Content-Length: ' . filesize($p->getFichier()));
        header('Cache-Control: private, max-age=86400');
        readfile($p->getFichier());
    }

    /** Supprime la photo id (POST + jeton anti-CSRF), mêmes droits que la modification du signalement. */
    public function supprimer(): void
    {
        $u = $this->exigerRole();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->rediriger('index.php?controleur=signalement&methode=lister');
        }
        $this->verifierCsrf();
        $dao = new PhotoDao();
        $p = $dao->findById((int) ($this->get['id'] ?? 0));
        $s = $this->chargerSignalement($p?->getSignalementId() ?? 0);
        $this->exigerModifiable($u, $s);
        $dao->delete($p->getId());
        @unlink($p->getFichier()); // fichier déjà absent : rien à faire
        $this->rediriger('index.php?controleur=signalement&methode=afficher&id=' . $s->getId());
    }

    /**
     * @return Signalement le signalement, s'il existe et est visible par l'utilisateur
     * @throws Exception (404) sinon, comme pour le détail du signalement
     */
    private function chargerSignalement(int $id): Signalement
    {
        $s = (new SignalementDao())->findById($id);
        if (!$s || !$s->estVisiblePar($_SESSION['utilisateur'] ?? null)) {
            throw new Exception("Cette photo ou ce signalement n'existe pas.", 404);
        }
        return $s;
    }

    /** @throws Exception code 403 si $u ne peut pas modifier $s */
    private function exigerModifiable(array $u, Signalement $s): void
    {
        if (!$s->estModifiablePar($u)) {
            throw new Exception('Seul son auteur, tant que le signalement est non traité, ou la direction peut changer ses photos.', 403);
        }
    }
}
