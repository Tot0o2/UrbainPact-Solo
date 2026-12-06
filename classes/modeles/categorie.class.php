<?php
/**
 * @file categorie.class.php
 * @brief Catégorie d'un signalement (voirie, éclairage…).
 */
class Categorie
{
    public function __construct(
        private ?int $id = null,
        private string $libelle = '',
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): void { $this->libelle = $libelle; }
}
