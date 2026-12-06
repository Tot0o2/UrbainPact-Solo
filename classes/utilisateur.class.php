<?php
/**
 * @file utilisateur.class.php
 * @brief Utilisateur inscrit : citoyen, agent ou direction.
 */
class Utilisateur
{
    public const ROLES = ['citoyen', 'agent', 'direction'];

    /** @param string $motDePasse le hash du mot de passe, jamais le mot de passe en clair */
    public function __construct(
        private ?int $id = null,
        private string $nom = '',
        private string $prenom = '',
        private string $email = '',
        private string $motDePasse = '',
        private string $ville = '',
        private string $role = 'citoyen',
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function getMotDePasse(): string { return $this->motDePasse; }
    public function setMotDePasse(string $hash): void { $this->motDePasse = $hash; }
    public function getVille(): string { return $this->ville; }
    public function setVille(string $ville): void { $this->ville = $ville; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void { $this->role = $role; }
}
