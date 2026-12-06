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
  controller_utilisateur.class.php  connexion, déconnexion, inscription, liste (direction)
  validator.class.php           validation serveur d'un formulaire par tableau de règles
  bd.class.php                  connexion PDO (Singleton)
  utilisateur.class.php / utilisateur.dao.php   utilisateur et son DAO
  categorie.class.php / categorie.dao.php       catégorie et son DAO
templates/                 vues Twig, héritant de base_template.html.twig
config/config.example.json modèle de configuration (accès BDD)
sql/schema.sql             création des tables et triggers
sql/donnees_test.sql       jeu de données de test
tests/test_dao.php         vérification des DAO sur la base de test
tests/test_connexion.php   vérification de la connexion, des rôles et de l'inscription
tests/test_validator.php   vérification de la classe Validator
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
    class Controller {
        #Environment twig
        #array get
        #array post
        +call(string methode)
        #rediriger(string url)
        #exigerRole(string... roles) array
        #verifierCsrf()
    }
    class ControllerUtilisateur {
        +connexion()
        +deconnexion()
        +inscription()
        +lister()
        -validerInscription(array d, string mdp, string confirmation) array
        -connecter(Utilisateur u)
    }
    class Validator {
        -array regles
        -array messagesErreurs
        +valider(array donnees) bool
        +getMessagesErreurs() array
    }
    Controller <|-- ControllerUtilisateur
    ControllerUtilisateur ..> Validator
    ControllerUtilisateur ..> UtilisateurDao
    UtilisateurDao ..> Utilisateur
    CategorieDao ..> Categorie
    UtilisateurDao ..> Bd
    CategorieDao ..> Bd
```

### Connexion et rôles

- `index.php?controleur=utilisateur&methode=connexion` : connexion par email et mot de passe (`password_verify`). La session garde l'id, le prénom, le nom et le rôle ; son identifiant est régénéré à la connexion.
- `methode=inscription` : création d'un compte citoyen, mot de passe haché avec `password_hash`. Le rôle n'est jamais lu dans le formulaire. Validation côté client en HTML5 (types, `required`, `minlength`/`maxlength`, `pattern`, `placeholder` et `title` pour guider) et côté serveur avec la classe `Validator` (règles `obligatoire`, `longueur_min`, `longueur_max`, `format`), plus l'unicité de l'email et la confirmation du mot de passe. Les erreurs serveur s'affichent sous chaque champ.
- `methode=deconnexion` : en POST uniquement, depuis le bouton de la barre de navigation.
- Dans un contrôleur, `$this->exigerRole('direction')` réserve une page : un visiteur est envoyé vers la connexion, un autre rôle reçoit une erreur 403. Sans argument, elle accepte tout utilisateur connecté.
- Chaque formulaire POST contient `<input type="hidden" name="csrf" value="{{ csrf }}">`, et le contrôleur appelle `$this->verifierCsrf()` avant de traiter les données.
- Dans les vues, `utilisateur` (ou `null` pour un visiteur) donne l'utilisateur connecté : la barre de navigation s'adapte à son rôle.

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

Vérifier la classe de validation (sans base) : `php -d zend.assertions=1 tests/test_validator.php` (affiche `OK`).

Vérifier la connexion, les rôles et l'inscription, site lancé avec `php -S localhost:8000` : `php -d zend.assertions=1 tests/test_connexion.php` (affiche `OK`). Avec XAMPP, passer l'URL du site en argument, par exemple `php -d zend.assertions=1 tests/test_connexion.php http://localhost/UrbainPact-Solo`.

`config/config.json` contient les accès BDD : il est exclu du dépôt par `.gitignore`.

## Documentation

```bash
doxygen Doxyfile   # génère docs/html/index.html
```
