# UrbainPact

Application web de signalement citoyen : les habitants signalent des problèmes urbains géolocalisés et votent pour eux, la direction attribue des missions aux équipes municipales, et les agents suivent leur résolution.

Projet SAÉ 3.01, BUT Informatique, IUT de Bayonne.

## Technologies

- PHP 8.1+ orienté objet, sans framework
- Twig 3 (installé avec Composer) pour les vues
- Bootstrap 5 et DataTables (CDN)
- MySQL via PDO et requêtes préparées
- Doxygen pour la documentation

## Architecture

MVC simplifié avec un point d'entrée unique : `index.php?controleur=xxx&methode=yyy`.

```
index.php                  point d'entrée unique
include.php                autoload Composer, config, Twig
classes/
  controller.class.php          classe mère des contrôleurs
  controller_factory.class.php  instancie le contrôleur demandé
  controller_accueil.class.php  page d'accueil
  bd.class.php                  connexion PDO (Singleton)
  utilisateur.class.php / utilisateur.dao.php   utilisateur et son DAO
  categorie.class.php / categorie.dao.php       catégorie et son DAO
templates/                 vues Twig, héritant de base_template.html.twig
config/config.example.json modèle de configuration (accès BDD)
sql/schema.sql             création des tables et triggers
sql/donnees_test.sql       jeu de données de test
tests/test_dao.php         vérification des DAO sur la base de test
css/  js/                  styles et scripts
```

### Diagramme de classes (modèle)

```mermaid
classDiagram
    class Bd {
        -Bd instance$
        -PDO pdo
        +getInstance()$ Bd
        +getConnexion() PDO
    }
    class Utilisateur {
        -int id
        -string nom
        -string prenom
        -string email
        -string motDePasse
        -string ville
        -string role
    }
    class Categorie {
        -int id
        -string libelle
    }
    class UtilisateurDao {
        +findAll() Utilisateur[]
        +findById(int id) Utilisateur
        +findByEmail(string email) Utilisateur
        +insert(Utilisateur u)
    }
    class CategorieDao {
        +findAll() Categorie[]
        +findById(int id) Categorie
    }
    UtilisateurDao ..> Utilisateur
    CategorieDao ..> Categorie
    UtilisateurDao ..> Bd
    CategorieDao ..> Bd
```

### Ajouter une fonctionnalité

Pour une entité `xxx` :

1. `classes/xxx.class.php` : la classe métier.
2. `classes/xxx.dao.php` : la classe `XxxDao` qui fait les requêtes avec `Bd::getInstance()->getConnexion()`.
3. `classes/controller_xxx.class.php` : la classe `ControllerXxx extends Controller` et ses méthodes (`lister`, `afficher`…).
4. `templates/xxx_*.html.twig` : les vues.
5. `composer dump-autoload` pour que les nouvelles classes soient trouvées.

La page est alors accessible via `index.php?controleur=xxx&methode=lister`.

## Installation

```bash
composer install
cp config/config.example.json config/config.json   # puis renseigner les accès BDD
mysql -u root -p -e "CREATE DATABASE urbainpact CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p urbainpact < sql/schema.sql
mysql -u root -p urbainpact < sql/donnees_test.sql   # optionnel : données de test
php -S localhost:8000                               # puis ouvrir http://localhost:8000
```

Comptes de test (mot de passe `motdepasse` pour tous) : `direction@urbainpact.fr` (direction), `agent.voirie@urbainpact.fr` et `agent.lumiere@urbainpact.fr` (agents), `lea.martin@exemple.fr`, `hugo.garcia@exemple.fr` et `ines.bernard@exemple.fr` (citoyens).

Vérifier les DAO sur la base de test : `php -d zend.assertions=1 tests/test_dao.php` (affiche `OK`).

`config/config.json` contient les accès BDD : il est exclu du dépôt par `.gitignore`.

## Documentation

```bash
doxygen Doxyfile   # génère docs/html/index.html
```
