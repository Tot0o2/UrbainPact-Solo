<?php
/**
 * @file equipe.class.php
 * @brief Équipe municipale : ses compétences (catégories qu'elle traite) et ses agents.
 */
/** Équipe municipale : ses compétences (catégories qu'elle traite) et ses agents. */
class Equipe
{
    /**
     * @param int|null $id identifiant, null tant que l'équipe n'est pas enregistrée
     * @param string $nom nom de l'équipe (unique)
     * @param string $service service municipal de rattachement
     * @param Categorie[] $categories compétences de l'équipe (relation N-N, table competence)
     * @param Utilisateur[] $agents agents de l'équipe (relation 1-N, table agent)
     */
    public function __construct(
        private ?int $id = null,
        private string $nom = '',
        private string $service = '',
        private array $categories = [],
        private array $agents = [],
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function getService(): string { return $this->service; }
    public function setService(string $service): void { $this->service = $service; }
    /** @} */
    /** @return Categorie[] */
    public function getCategories(): array { return $this->categories; }
    /** @param Categorie[] $categories */
    public function setCategories(array $categories): void { $this->categories = $categories; }
    /** @return Utilisateur[] */
    public function getAgents(): array { return $this->agents; }
    /** @param Utilisateur[] $agents */
    public function setAgents(array $agents): void { $this->agents = $agents; }
}
