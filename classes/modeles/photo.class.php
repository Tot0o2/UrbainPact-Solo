<?php
/**
 * @file photo.class.php
 * @brief Photo jointe à un signalement (relation 1-N : un signalement a plusieurs photos).
 *
 * Le fichier est rangé dans uploads/ sous un nom aléatoire ; la base ne garde que ce nom.
 */
/** Photo jointe à un signalement (relation 1-N : un signalement a plusieurs photos). */
class Photo
{
    /** Types acceptés (lus dans le contenu du fichier) et l'extension donnée au fichier enregistré. */
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    /** Taille maximale d'une photo, en octets (5 Mo). */
    public const TAILLE_MAX = 5 * 1024 * 1024;
    /** Nombre maximal de photos par signalement. */
    public const MAX_PAR_SIGNALEMENT = 5;
    /** Dossier des fichiers, interdit d'accès direct par uploads/.htaccess : les photos passent par ControllerPhoto::voir(). */
    public const DOSSIER = __DIR__ . '/../../uploads/';

    /**
     * @param int|null $id identifiant, null tant que la photo n'est pas enregistrée
     * @param string $chemin nom du fichier dans DOSSIER, par exemple 3f9a….jpg
     * @param string $dateAjout date et heure de l'envoi
     * @param int|null $signalementId signalement auquel la photo est jointe
     */
    public function __construct(
        private ?int $id = null,
        private string $chemin = '',
        private string $dateAjout = '',
        private ?int $signalementId = null,
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getChemin(): string { return $this->chemin; }
    public function getDateAjout(): string { return $this->dateAjout; }
    public function getSignalementId(): ?int { return $this->signalementId; }
    /** @} */

    /** @return string chemin complet du fichier sur le disque */
    public function getFichier(): string { return self::DOSSIER . $this->chemin; }

    /** @return string type MIME du fichier, d'après l'extension choisie à l'enregistrement */
    public function getTypeMime(): string { return array_search(pathinfo($this->chemin, PATHINFO_EXTENSION), self::TYPES, true); }

    /**
     * Génère un nom de fichier imprévisible, sans rien garder du nom envoyé par l'utilisateur.
     * @param string $typeMime une clé de TYPES
     */
    public static function nomAleatoire(string $typeMime): string
    {
        return bin2hex(random_bytes(16)) . '.' . self::TYPES[$typeMime];
    }
}
