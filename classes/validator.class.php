<?php
/**
 * @file validator.class.php
 * @brief Validation côté serveur des données d'un formulaire à partir d'un tableau de règles
 * (technique « classe de validation » de l'atelier Formulaires).
 */
class Validator
{
    /** @var array erreurs du dernier appel à valider(), une par champ */
    private array $messagesErreurs = [];

    /**
     * @param array $regles règles par champ, par exemple
     * ['email' => ['obligatoire' => true, 'longueur_max' => 180, 'format' => FILTER_VALIDATE_EMAIL]].
     * Règles possibles : obligatoire, longueur_min, longueur_max, format (expression régulière ou FILTER_VALIDATE_EMAIL),
     * valeur_min et valeur_max (nombres ; à placer après un format qui garantit un nombre).
     */
    public function __construct(private array $regles) {}

    /**
     * Vérifie les données par rapport aux règles.
     * @param array $donnees données du formulaire (souvent $_POST)
     * @return bool true si toutes les règles sont respectées
     */
    public function valider(array $donnees): bool
    {
        $this->messagesErreurs = [];
        foreach ($this->regles as $champ => $regles) {
            $erreur = $this->validerChamp(trim((string) ($donnees[$champ] ?? '')), $regles);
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
}
