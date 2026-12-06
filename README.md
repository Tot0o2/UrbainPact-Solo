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
templates/                 vues Twig, héritant de base_template.html.twig
config/config.example.json modèle de configuration (accès BDD)
sql/schema.sql             création des tables
css/  js/                  styles et scripts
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
mysql -u root -p urbainpact < sql/schema.sql
php -S localhost:8000                               # puis ouvrir http://localhost:8000
```

`config/config.json` contient les accès BDD : il est exclu du dépôt par `.gitignore`.

## Documentation

```bash
doxygen Doxyfile   # génère docs/html/index.html
```
