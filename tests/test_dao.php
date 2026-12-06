<?php
/**
 * @file test_dao.php
 * @brief Vérifie les DAO sur la base de test : php tests/test_dao.php
 * À lancer après schema.sql et donnees_test.sql (insère puis supprime un utilisateur).
 */
require_once __DIR__ . '/../include.php';

$cats = (new CategorieDao())->findAll();
assert(count($cats) === 5 && $cats[0]->getLibelle() === 'Éclairage public');
assert((new CategorieDao())->findById(3)->getLibelle() === 'Propreté');
assert((new CategorieDao())->findById(999) === null);

$dao = new UtilisateurDao();
$dir = $dao->findByEmail('direction@urbainpact.fr');
assert($dir->getRole() === 'direction' && password_verify('motdepasse', $dir->getMotDePasse()));
assert($dao->findById($dir->getId())->getEmail() === 'direction@urbainpact.fr');
assert($dao->findByEmail("' OR 1=1 -- ") === null);

$u = new Utilisateur(null, 'Test', 'Toto', 'toto@test.fr', password_hash('x', PASSWORD_DEFAULT), 'Bayonne');
$dao->insert($u);
assert($u->getId() > 0 && $dao->findById($u->getId())->getRole() === 'citoyen');
Bd::getInstance()->getConnexion()->prepare('DELETE FROM utilisateur WHERE id = ?')->execute([$u->getId()]);

echo "OK\n";
