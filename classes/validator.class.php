<?php
/**
 * @file validator.class.php
 * @brief Validation côté serveur des données d'un formulaire à partir d'un tableau de règles
 * (technique « classe de validation » de l'atelier Formulaires).
 */
/** Validation côté serveur des données d'un formulaire à partir d'un tableau de règles. */
class Validator
{
    /** Erreurs du dernier appel à valider(), une par champ */
    private array $messagesErreurs = [];

    /**
     * @param array $regles règles par champ, par exemple
     * ['email' => ['obligatoire' => true, 'longueur_max' => 180, 'format' => FILTER_VALIDATE_EMAIL]].
     * Règles possibles : obligatoire, longueur_min, longueur_max, format (expression régulière ou FILTER_VALIDATE_EMAIL),
     * valeur_min et valeur_max (nombres ; à placer après un format qui garantit un nombre).
     * Pour un fichier envoyé (élément de $_FILES) : obligatoire, taille_max (octets) et types_mime
     * (types acceptés, lus dans le contenu du fichier et non dans son nom ou ce qu'annonce le navigateur).
     */
    public function __construct(private array $regles) {}

    /**
     * Vérifie les données par rapport aux règles.
     * @param array $donnees données du formulaire (souvent $_POST, ou $_FILES pour les fichiers)
     * @return bool true si toutes les règles sont respectées
     */
    public function valider(array $donnees): bool
    {
        $this->messagesErreurs = [];
        foreach ($this->regles as $champ => $regles) {
            $valeur = $donnees[$champ] ?? '';
            $erreur = is_array($valeur) ? $this->validerFichier($valeur, $regles) : $this->validerChamp(trim((string) $valeur), $regles);
            if ($erreur !== null) {
                $this->messagesErreurs[$champ] = $erreur;
            }
        }
        return !$this->messagesErreurs;
    }

    /** @return array messages d'erreur indexés par nom de champ */
    public function getMessagesErreurs(): array
    {
        return $this->messagesErreurs;
    }

    /** @return string|null le premier message d'erreur du champ, ou null s'il est valide */
    private function validerChamp(string $valeur, array $regles): ?string
    {
        if ($valeur === '') {
            return ($regles['obligatoire'] ?? false) ? 'Ce champ est obligatoire.' : null;
        }
        foreach ($regles as $regle => $parametre) {
            $erreur = match ($regle) {
                'longueur_min' => mb_strlen($valeur) < $parametre ? "Au moins $parametre caractères." : null,
                'longueur_max' => mb_strlen($valeur) > $parametre ? "$parametre caractères au maximum." : null,
                'format' => ($parametre === FILTER_VALIDATE_EMAIL ? filter_var($valeur, FILTER_VALIDATE_EMAIL) === false
                    : !preg_match($parametre, $valeur)) ? 'Format invalide.' : null,
                'valeur_min' => (float) $valeur < $parametre ? "Au moins $parametre." : null,
                'valeur_max' => (float) $valeur > $parametre ? "$parametre au maximum." : null,
                default => null,
            };
            if ($erreur !== null) {
                return $erreur;
            }
        }
        return null;
    }

    /**
     * @param array $f un fichier de $_FILES (name, tmp_name, size, error)
     * @param array $regles règles du champ (obligatoire, taille_max, types_mime)
     * @return string|null le premier message d'erreur, ou null si le fichier est valide (ou absent et facultatif)
     */
    private function validerFichier(array $f, array $regles): ?string
    {
        $erreurEnvoi = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($erreurEnvoi === UPLOAD_ERR_NO_FILE) {
            return ($regles['obligatoire'] ?? false) ? 'Choisissez un fichier.' : null;
        }
        if (in_array($erreurEnvoi, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return 'Fichier trop lourd.';
        }
        if ($erreurEnvoi !== UPLOAD_ERR_OK) {
            return "L'envoi du fichier a échoué, réessayez.";
        }
        foreach ($regles as $regle => $parametre) {
            $erreur = match ($regle) {
                'taille_max' => $f['size'] > $parametre ? round($parametre / 1048576, 1) . ' Mo au maximum.' : null,
                // finfo lit les premiers octets du fichier : un .php renommé en .jpg est refusé
                'types_mime' => !in_array((new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']), $parametre, true)
                    ? 'Type de fichier non accepté.' : null,
                default => null,
            };
            if ($erreur !== null) {
                return $erreur;
            }
        }
        return null;
    }
}
