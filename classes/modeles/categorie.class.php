<?php
/**
 * @file categorie.class.php
 * @brief Catégorie d'un signalement (voirie, éclairage…).
 */
/** Catégorie d'un signalement (voirie, éclairage…). */
class Categorie
{
    /**
     * @param int|null $id identifiant, null tant que la catégorie n'est pas enregistrée
     * @param string $libelle nom affiché, par exemple « Voirie »
     */
    public function __construct(
        private ?int $id = null,
        private string $libelle = '',
    ) {}

    /** @name Accesseurs */
    /** @{ */
    /** Lit ou modifie l'attribut du même nom. */
    public function getId(): ?int { return $this->id; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): void { $this->libelle = $libelle; }
    /** @} */
}
