# UrbainPact

Application web de signalement citoyen pour la ville de Bayonne. Les habitants signalent un problème de l'espace public (nid-de-poule, lampadaire en panne, dépôt sauvage) avec sa position et des photos. Ils votent pour faire remonter les plus urgents, la direction confie chaque signalement à une équipe municipale compétente, et les agents suivent la mission jusqu'à sa résolution.

Projet SAÉ 3.01, BUT Informatique, IUT de Bayonne.

## Comment ce projet a été réalisé

La SAÉ était un projet de groupe. J'ai voulu maîtriser l'application de bout en bout, alors j'en ai fait cette version complète, seul, **avec l'aide de l'IA (Claude) comme binôme de programmation**.

- **Mon rôle :** j'ai défini les fonctionnalités et leur ordre, choisi l'architecture (MVC sans framework, DAO, Twig) et le modèle de données, relu et testé chaque étape, et accepté, corrigé ou refusé les propositions de l'IA. Chaque étape a fait l'objet d'une pull request.
- **Le rôle de l'IA :** écrire le code plus vite, proposer des solutions, expliquer les erreurs et faire un audit de sécurité.
- **Ce que j'en retiens :** relire et comprendre du code que je n'ai pas tapé avant de le garder, comme dans une relecture de code en équipe.

**Stack :** PHP 8 objet sans framework · MySQL (PDO, requêtes préparées, triggers, transactions) · Twig 3 · Bootstrap 5 · DataTables · Leaflet / OpenStreetMap · tests par assertions · documentation Doxygen

## Aperçu

### Visiteur : l'accueil
Les chiffres du moment et le fonctionnement en 3 étapes : signaler, voter, suivre.

![Page d'accueil](docs/captures/accueil.png)

### Tout le monde : la liste et la carte des signalements
Filtres par catégorie, statut et période, carte avec un marqueur par signalement, et tableau trié par score (votes) puis par date.

![Liste et carte des signalements](docs/captures/liste-carte.png)

### Citoyen : le détail d'un signalement
Le statut, l'équipe chargée de la mission, l'historique daté de chaque changement et les photos. Un citoyen peut voter pour ou contre les signalements des autres.

![Détail d'un signalement](docs/captures/detail-signalement.png)

### Direction : attribuer à une équipe compétente
Seules les équipes qui ont la compétence de la catégorie sont proposées. Le serveur refuse toute autre équipe.

| Attribution d'une mission | Gestion des équipes |
|---|---|
| ![Attribuer un signalement](docs/captures/attribution-mission.png) | ![Liste des équipes](docs/captures/equipes.png) |

### Agent : « Mes missions »
L'agent fait avancer les missions de son équipe : attribuée → en cours → clôturée. La clôture passe le signalement à « résolu ».

![Mes missions](docs/captures/mes-missions-agent.png)





## Fonctionnalités par rôle

| Rôle | Ce qu'il peut faire |
|---|---|
| Visiteur (non connecté) | Voir la liste, la carte et le détail des signalements approuvés, filtrer la liste, s'inscrire, se connecter. |
| Citoyen | Tout ce que fait le visiteur, plus : créer un signalement avec sa position sur la carte et jusqu'à 5 photos, modifier ou supprimer les siens tant qu'ils ne sont pas traités, voter pour ou contre les signalements des autres, suivre l'avancement des siens (mission, statut, historique). |
| Direction | Voir tous les signalements, les modifier, les approuver ou les supprimer ; gérer les équipes (compétences et agents) ; attribuer un signalement à une équipe compétente, réattribuer ou annuler la mission ; voir la liste des utilisateurs et l'auteur de chaque changement de statut. |
| Agent | Voir tous les signalements ; sur la page « Mes missions », faire avancer les missions de son équipe (attribuée → en cours → clôturée). La clôture passe le signalement « résolu ». |

Un agent ne vote pas et ne crée pas de signalement ; un citoyen n'attribue pas de mission. Une page interdite renvoie une erreur 403, une page inexistante une erreur 404.

## Technologies

- PHP 8.1+ orienté objet, sans framework
- Twig 3 (installé avec Composer) pour les vues
- Bootstrap 5 et DataTables (CDN)
- Leaflet 1.9 (CDN) et les tuiles OpenStreetMap pour les cartes, sans clé API
- MySQL via PDO et requêtes préparées
- Doxygen pour la documentation

## Architecture

MVC simplifié avec un point d'entrée unique : `index.php?controleur=xxx&methode=yyy`.

```
index.php                  point d'entrée unique
include.php                autoload Composer, config, Twig
classes/
  validator.class.php           validation serveur d'un formulaire par tableau de règles
  controllers/
    controller.class.php          classe mère des contrôleurs
    controller_factory.class.php  instancie le contrôleur demandé
    controller_accueil.class.php  page d'accueil
    controller_utilisateur.class.php  connexion, déconnexion, inscription, liste (direction)
    controller_signalement.class.php  CRUD des signalements selon le rôle
    controller_photo.class.php    ajout, affichage et suppression des photos d'un signalement
    controller_vote.class.php     vote +1 / -1 des citoyens
    controller_equipe.class.php   CRUD des équipes, leurs compétences et leurs agents (direction)
    controller_mission.class.php  attribution des signalements aux équipes (direction), suivi du statut (agents)
  modeles/
    bd.class.php                  connexion PDO (Singleton)
    utilisateur.class.php / utilisateur.dao.php   utilisateur et son DAO
    categorie.class.php / categorie.dao.php       catégorie et son DAO
    signalement.class.php / signalement.dao.php   signalement (avec sa catégorie) et son DAO
    photo.class.php / photo.dao.php               photo d'un signalement et son DAO
    vote.class.php / vote.dao.php                 vote d'un citoyen sur un signalement et son DAO
    equipe.class.php / equipe.dao.php             équipe (avec ses compétences et ses agents) et son DAO
    mission.class.php / mission.dao.php           mission (signalement confié à une équipe) et son DAO
    historique.class.php / historique.dao.php     changement de statut d'un signalement ou de sa mission, et son DAO
templates/                 vues Twig, héritant de base_template.html.twig
  base_template.html.twig, macros.html.twig (champ de formulaire), accueil, erreur
  utilisateur/             connexion, inscription, lister
  signalement/             lister, afficher, formulaire
  equipe/                  lister, afficher, formulaire
  mission/                 lister, formulaire, mes_missions
uploads/                   photos envoyées (accès direct interdit par uploads/.htaccess, non versionnées)
.htaccess                  interdit par le web .git, sql, tests, vendor, templates, classes et les fichiers du projet
config/config.example.json modèle de configuration (accès BDD) ; config/.htaccess en interdit l'accès par le web
sql/schema.sql             création des tables et triggers
sql/donnees_test.sql       jeu de données de test
tests/test_dao.php         vérification des DAO sur la base de test
tests/test_connexion.php   vérification de la connexion, des rôles et de l'inscription
tests/test_validator.php   vérification de la classe Validator
tests/test_signalement.php vérification du CRUD des signalements et des droits
tests/test_photo.php       vérification de l'envoi des photos, de leurs contrôles et des droits
tests/test_vote.php        vérification du vote, du score, du tri par priorité et des droits
tests/test_equipe.php      vérification du CRUD des équipes, des compétences, des agents et des droits
tests/test_mission.php     vérification de l'attribution, de la réattribution, de l'annulation et des droits
tests/test_suivi.php       vérification du suivi des missions par les agents, du statut du signalement et des droits
tests/test_filtres_historique.php  vérification des filtres de la liste et de l'historique des statuts
tests/test_securite.php    vérification des correctifs de l'audit de sécurité (erreurs, iframe, session, modération)
tests/test_fichiers_proteges.php  vérification du .htaccess : fichiers sensibles bloqués (Apache seulement)
tests/http.php             outils communs aux tests HTTP
css/  js/                  styles et scripts (js/carte.js : cartes Leaflet)
Doxyfile                   configuration de Doxygen
docs/html/                 documentation générée par Doxygen (ouvrir docs/html/index.html)
```

### Diagramme de classes (modèle)

```mermaid
classDiagram
    class Bd {
        -Bd instance$
        -PDO pdo
        -__construct()
        -__clone()
        +__wakeup()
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
        +findByRole(string role) Utilisateur[]
        +insert(Utilisateur u)
        -findOne(string condition, valeur) Utilisateur
        -hydrate(array ligne) Utilisateur
    }
    class CategorieDao {
        +findAll() Categorie[]
        +findById(int id) Categorie
        -hydrate(array ligne) Categorie
    }
    class Signalement {
        +STATUTS$
        -int id
        -string titre
        -string description
        -string latitude
        -string longitude
        -Categorie categorie
        -int utilisateurId
        -string statut
        -int nbVotes
        -bool approuve
        -string dateCreation
        -string dateResolution
        -string auteur
        +estVisiblePar(array u) bool
        +estModifiablePar(array u) bool
    }
    class Photo {
        +TYPES$
        +TAILLE_MAX$
        +MAX_PAR_SIGNALEMENT$
        -int id
        -string chemin
        -string dateAjout
        -int signalementId
        +getFichier() string
        +getTypeMime() string
        +nomAleatoire(string typeMime)$ string
    }
    class PhotoDao {
        +findBySignalement(int signalementId) Photo[]
        +findById(int id) Photo
        +insert(Photo p)
        +delete(int id)
        -hydrate(array l) Photo
    }
    class ControllerPhoto {
        +ajouter()
        +voir()
        +supprimer()
        -chargerSignalement(int id) Signalement
        -exigerModifiable(array u, Signalement s)
    }
    class Vote {
        +VALEURS$
        -int id
        -int valeur
        -int utilisateurId
        -int signalementId
        -string dateVote
    }
    class VoteDao {
        +find(int utilisateurId, int signalementId) Vote
        +enregistrer(Vote v)
        +delete(int utilisateurId, int signalementId)
    }
    class ControllerVote {
        +voter()
    }
    class Equipe {
        -int id
        -string nom
        -string service
        -Categorie[] categories
        -Utilisateur[] agents
    }
    class EquipeDao {
        +findAll() Equipe[]
        +findById(int id) Equipe
        +findByCompetence(int categorieId) Equipe[]
        +findIdByAgent(int agentId) int
        +nomPris(string nom, int saufId) bool
        +equipesDesAgents() array
        +insert(Equipe e)
        +update(Equipe e)
        +delete(int id) bool
        -ecrireLiens(Equipe e)
        -transaction(callable f)
        -charger(string where, array params) Equipe[]
    }
    class ControllerEquipe {
        +lister()
        +afficher()
        +creer()
        +modifier()
        +supprimer()
        -traiterFormulaire(Equipe e, array categories, array agents) array
        -choisir(string champ, array permis) array
        -charger() Equipe
        -formulaire(Equipe e)
    }
    class Mission {
        +STATUTS$
        +SUIVANT$
        -int id
        -int signalementId
        -Equipe equipe
        -int utilisateurId
        -string statut
        -string dateAttribution
        -string dateCloture
        -string titreSignalement
        -string categorie
        +estActive() bool
        +statutSuivant() string
    }
    class MissionDao {
        +findAll() Mission[]
        +findById(int id) Mission
        +findActive(int signalementId) Mission
        +findBySignalement(int signalementId) Mission
        +findByEquipe(int equipeId) Mission[]
        +changerStatut(Mission m, string ancien, int utilisateurId) bool
        +insert(Mission m) bool
        +update(Mission m)
        +delete(Mission m, int utilisateurId) bool
        -historiser(int signalementId, string objet, string statut, int utilisateurId)
        -transaction(callable f) bool
        -hydrate(array l) Mission
    }
    class ControllerMission {
        +lister()
        +mesMissions()
        +changerStatut()
        +creer()
        +modifier()
        +supprimer()
        -formulaire(Mission m, Signalement s)
        -traiterFormulaire(Mission m, array equipes) array
        -chargerSignalement(int id) Signalement
        -chargerActive() Mission
    }
    class Historique {
        +OBJETS$
        -int id
        -int signalementId
        -string objet
        -string statut
        -int utilisateurId
        -string dateChangement
        -string auteur
        +getLibelle() string
    }
    class HistoriqueDao {
        +findBySignalement(int signalementId) Historique[]
        +insert(Historique h)
    }
    class SignalementDao {
        +findAll(bool tous, int utilisateurId, array filtres) Signalement[]
        +findById(int id) Signalement
        +insert(Signalement s)
        +update(Signalement s)
        +delete(int id)
        -champsModifiables(Signalement s) array
        -hydrate(array l) Signalement
    }
    class ControllerSignalement {
        +lister()
        +afficher()
        +creer()
        +modifier()
        +supprimer()
        -traiterFormulaire(Signalement s, bool moderation) array
        -chargerVisible() Signalement
        -afficherFormulaire(Signalement s, array erreurs, bool moderation)
        -exigerModifiable(array u, Signalement s)
    }
    class Controller {
        #FilesystemLoader loader
        #Environment twig
        #array get
        #array post
        +call(string methode)
        #rediriger(string url)
        #exigerRole(string... roles) array
        #verifierCsrf()
        #getPdo() PDO
    }
    class ControllerAccueil {
        +afficher()
    }
    class ControllerFactory {
        +getController(string controleur, loader, twig)$ Controller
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
        -validerChamp(string valeur, array regles) string
        -validerFichier(array f, array regles) string
    }
    ControllerFactory ..> Controller : instancie
    Controller <|-- ControllerAccueil
    Controller <|-- ControllerUtilisateur
    Controller <|-- ControllerSignalement
    Controller <|-- ControllerPhoto
    Controller <|-- ControllerVote
    Controller <|-- ControllerEquipe
    Controller <|-- ControllerMission
    ControllerMission ..> Validator
    ControllerMission ..> MissionDao
    ControllerMission ..> EquipeDao
    ControllerMission ..> SignalementDao
    ControllerSignalement ..> MissionDao
    ControllerSignalement ..> HistoriqueDao
    MissionDao ..> HistoriqueDao
    HistoriqueDao ..> Historique
    HistoriqueDao ..> Bd
    Historique "0..*" --> "1" Signalement : signalement
    Historique "0..*" --> "1" Utilisateur : auteur
    MissionDao ..> Mission
    MissionDao ..> Bd
    Mission "0..*" --> "1" Signalement : signalement
    Mission "0..*" --> "1" Equipe : équipe
    ControllerEquipe ..> Validator
    ControllerEquipe ..> EquipeDao
    ControllerEquipe ..> CategorieDao
    ControllerEquipe ..> UtilisateurDao
    EquipeDao ..> Equipe
    EquipeDao ..> Bd
    Equipe "0..*" --> "1..*" Categorie : compétences
    Equipe "0..1" --> "0..*" Utilisateur : agents
    ControllerVote ..> Validator
    ControllerVote ..> VoteDao
    ControllerVote ..> SignalementDao
    ControllerSignalement ..> VoteDao
    VoteDao ..> Vote
    VoteDao ..> Bd
    Vote "0..*" --> "1" Signalement : signalement
    Vote "0..*" --> "1" Utilisateur : citoyen
    ControllerPhoto ..> Validator
    ControllerPhoto ..> PhotoDao
    ControllerPhoto ..> SignalementDao
    ControllerSignalement ..> PhotoDao
    PhotoDao ..> Photo
    PhotoDao ..> Bd
    Photo "0..*" --> "1" Signalement : signalement
    ControllerSignalement ..> Validator
    ControllerSignalement ..> SignalementDao
    ControllerSignalement ..> CategorieDao
    SignalementDao ..> Signalement
    SignalementDao ..> Bd
    Signalement "0..*" --> "1" Categorie : catégorie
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
- Chaque formulaire POST contient un champ caché `csrf` qui vaut `{{ csrf }}`, et le contrôleur appelle `$this->verifierCsrf()` avant de traiter les données.
- Dans les vues, `utilisateur` (ou `null` pour un visiteur) donne l'utilisateur connecté : la barre de navigation s'adapte à son rôle.

### Signalements

| Action | URL (`index.php?controleur=signalement&methode=…`) | Qui |
|---|---|---|
| Lister (DataTables) | `lister` | tout le monde : les approuvés ; un citoyen voit aussi les siens en attente ; agents et direction voient tout |
| Voir le détail | `afficher&id=N` | mêmes règles ; un signalement non visible renvoie 404 |
| Créer | `creer` | citoyen |
| Modifier | `modifier&id=N` | l'auteur tant que le statut est « non traité », ou la direction (qui peut aussi l'approuver) |
| Supprimer | `supprimer&id=N` (POST + CSRF) | mêmes droits que la modification |

- Relation 1-N : un signalement a une catégorie, choisie dans une liste déroulante remplie par `CategorieDao` ; le serveur vérifie qu'elle existe.
- Validation HTML5 (`required`, `minlength`/`maxlength`, `type="number"` avec `min`/`max`/`step`, `placeholder`, `title`, texte d'aide) et serveur avec `Validator` (règles `valeur_min`/`valeur_max` ajoutées pour la latitude et la longitude).
- Un nouveau signalement est « non traité » et « en attente » jusqu'à son approbation par la direction. Il passe « en cours » quand la direction l'attribue à une équipe (voir Missions).
- Les règles de visibilité et de modification sont dans `Signalement::estVisiblePar()` et `estModifiablePar()`, partagées avec les photos.

### Carte

- La page `lister` affiche au-dessus du tableau une carte centrée sur Bayonne avec un marqueur par signalement de la liste : mêmes données, donc mêmes droits que le tableau. La popup donne le titre (lien vers le détail) et la catégorie.
- Dans le formulaire de création ou de modification, un clic sur la carte remplit la latitude et la longitude (6 décimales) ; une saisie à la main déplace le marqueur. Les champs gardent leur validation HTML5 et serveur.
- Anti-XSS : Twig échappe le JSON des points dans l'attribut `data-points`, et `js/carte.js` construit les popups avec `textContent`, jamais en HTML.
- Leaflet est chargé depuis jsDelivr avec un contrôle d'intégrité (`integrity`), seulement sur les pages qui ont une carte (macros `leaflet_css` et `leaflet_js` de `templates/macros.html.twig`).
- Tuiles : `tile.openstreetmap.org`, données © contributeurs OpenStreetMap sous licence ODbL. L'attribution reste visible en bas de la carte, comme l'exige la [politique d'usage des tuiles](https://operations.osmfoundation.org/policies/tiles/), qui convient à un trafic faible comme celui de ce projet.

### Photos

| Action | URL (`index.php?controleur=photo&methode=…`) | Qui |
|---|---|---|
| Ajouter | `ajouter&id=N` (POST multipart + CSRF, N = signalement), formulaire sur le détail | ceux qui peuvent modifier le signalement |
| Voir | `voir&id=N` (N = photo) | ceux qui voient le signalement ; sinon 404 |
| Supprimer | `supprimer&id=N` (POST + CSRF) | ceux qui peuvent modifier le signalement |

- Relation 1-N : un signalement a jusqu'à 5 photos (`Photo::MAX_PAR_SIGNALEMENT`).
- Contrôles serveur avec `Validator` (règles `taille_max` et `types_mime` ajoutées pour les fichiers) : 5 Mo au maximum, JPEG, PNG ou WebP. Le type est lu dans le contenu du fichier (`finfo`), pas dans son nom ni dans le type annoncé par le navigateur. Côté client : `accept`, `required`, texte d'aide, et un message si le fichier dépasse 5 Mo (`js/script.js`).
- Le fichier est enregistré avec `move_uploaded_file` sous un nom aléatoire (32 caractères hexadécimaux) et une extension déduite du type réel : rien du nom envoyé n'est gardé, donc pas de `.php` possible. La base ne garde que ce nom.
- `uploads/` est fermé par `.htaccess` (Apache) : les photos passent par `voir`, qui vérifie les droits et envoie `Content-Type` exact, `X-Content-Type-Options: nosniff` et une CSP qui interdit tout script. Le serveur intégré `php -S` ignore `.htaccess`, mais les noms aléatoires restent introuvables.
- Supprimer une photo efface la ligne puis le fichier ; supprimer un signalement efface aussi les fichiers de ses photos.
- Prérequis : l'extension PHP `fileinfo` (active par défaut dans XAMPP) et `upload_max_filesize` d'au moins 5M dans `php.ini` (sinon les photos plus lourdes que la limite PHP sont refusées avec « Fichier trop lourd »).

### Votes

| Action | URL | Qui |
|---|---|---|
| Voter | `index.php?controleur=vote&methode=voter&id=N` (POST `valeur` = 1 ou -1, + CSRF), boutons sur le détail | un citoyen, sur un signalement qu'il voit et dont il n'est pas l'auteur |

- Relation N-N entre citoyens et signalements, portée par la table `vote`. Un seul vote par citoyen et par signalement, garanti par la clé `UNIQUE (utilisateur_id, signalement_id)` : `VoteDao::enregistrer()` fait un `INSERT … ON DUPLICATE KEY UPDATE`.
- Voter « Contre » après « Pour » change le vote ; recliquer sur son vote le retire. Le bouton du vote en cours est plein et porte `aria-pressed="true"`.
- Le score (`nb_votes`) est recalculé par les triggers `trg_vote_ai`, `trg_vote_ad` et `trg_vote_au` de `sql/schema.sql`, jamais par le PHP.
- Agents et direction n'ont pas de boutons et reçoivent 403. Un signalement invisible renvoie 404, comme son détail. Une valeur autre que 1 ou -1 est refusée par `Validator` (400).
- Priorité : la liste est triée par score décroissant, puis du plus récent au plus ancien (SQL et ordre initial de DataTables).

### Équipes

| Action | URL (`index.php?controleur=equipe&methode=…`) | Qui |
|---|---|---|
| Lister (DataTables) | `lister`, lien « Équipes » du menu | direction |
| Voir le détail | `afficher&id=N`, lien sur le nom dans la liste | direction |
| Créer | `creer` | direction |
| Modifier | `modifier&id=N` | direction |
| Supprimer | `supprimer&id=N` (POST + CSRF) | direction, si aucune mission n'est attribuée à l'équipe (sinon 400) |

- Relation N-N : les compétences d'une équipe (table `competence`) sont choisies dans une liste à choix multiple (`select multiple required`, `name="categories[]"`). Au moins une est obligatoire.
- Relation 1-N : les agents de l'équipe (table `agent`) sont des cases à cocher parmi les utilisateurs de rôle agent. Un agent n'a qu'une équipe : le cocher le retire de son équipe actuelle (affichée à côté de son nom), le décocher le laisse sans équipe.
- Validation serveur : `Validator` pour le nom (3 à 100 caractères, unique) et le service (2 à 100) ; chaque id envoyé doit être une catégorie existante ou un utilisateur de rôle agent, sinon le formulaire est refusé (protection contre un formulaire trafiqué).
- `EquipeDao` écrit l'équipe, ses compétences et ses agents dans une transaction (`beginTransaction`, `commit`, `rollBack`) : si une ligne échoue, rien n'est enregistré. La table de liaison est vidée puis réécrite.
- Supprimer une équipe retire ses agents (qui restent inscrits) et ses compétences, dans une transaction ; une équipe qui a des missions est gardée.

### Missions

| Action | URL (`index.php?controleur=mission&methode=…`) | Qui |
|---|---|---|
| Lister (DataTables) | `lister`, lien « Missions » du menu | direction |
| Attribuer | `creer&id=N` (N = signalement), bouton « Attribuer à une équipe » sur le détail | direction, si le signalement est approuvé et non traité (sinon 400) |
| Réattribuer | `modifier&id=N` (N = mission) | direction, si la mission n'est pas clôturée (sinon 400) |
| Annuler | `supprimer&id=N` (POST + CSRF) | direction, si la mission n'est pas clôturée (sinon 400) |
| Mes missions (DataTables) | `mesMissions`, lien « Mes missions » du menu | agent : les missions de son équipe |
| Changer le statut | `changerStatut&id=N` (POST + CSRF, champ `statut`) | agent de l'équipe de la mission (sinon 403), vers le statut suivant seulement (sinon 400) |

- Relation 1-N : une mission est confiée à une équipe, choisie dans une liste déroulante (`select required`). Seules les équipes qui ont la compétence de la catégorie du signalement (`EquipeDao::findByCompetence()`) sont proposées ; le serveur refuse toute autre équipe (formulaire trafiqué, ou compétence retirée entre-temps). S'il n'y en a aucune, la page renvoie vers la gestion des équipes.
- Statut : attribuer passe le signalement « en cours » (son auteur ne peut plus le modifier), annuler supprime la mission et le remet « non traité ». Les deux écritures se font dans une transaction. Réattribuer change l'équipe et remet la mission à « attribuée », datée du jour.
- Un signalement n'a qu'une mission active : l'insertion ne passe que si le signalement est encore « non traité » (`UPDATE … WHERE statut = 'non_traite'` dans la transaction), ce qui bloque un double envoi.
- Le détail d'un signalement montre l'équipe chargée de sa mission à tous ceux qui le voient ; les boutons sont réservés à la direction. Les missions clôturées restent dans la liste, sans actions.
- Suivi par les agents : la page « Mes missions » liste les missions de l'équipe de l'agent, celles à faire d'abord. Un bouton fait passer chaque mission à l'étape suivante, sans retour ni saut (`Mission::SUIVANT`) : attribuée → en cours (« Commencer ») → clôturée (« Clôturer », avec confirmation). Le serveur valide le statut envoyé avec `Validator` puis vérifie que c'est bien le suivant (400 sinon), et qu'il vient d'un agent de l'équipe (403 sinon).
- Clôturer date la mission et passe le signalement « résolu », daté aussi, dans une transaction. Le changement ne passe que si la mission est encore au statut lu (`UPDATE … WHERE statut = :ancien`) : un double clic, ou une mission réattribuée ou annulée entre-temps, est refusé (400).
- Le citoyen suit son signalement : le détail montre l'équipe, le statut de la mission et sa date de clôture, et la liste marque ses signalements d'un badge « Le vôtre » à côté de leur statut.

### Filtres de la liste

- La page `lister` a un formulaire en GET (l'URL filtrée peut se partager) : catégorie (liste remplie par `CategorieDao`), statut, et période de création (« à partir du », « jusqu'au », jours inclus). Tous les filtres sont facultatifs et se combinent.
- Le serveur revalide chaque valeur avec `Validator` (formats : id numérique, statut connu, date `AAAA-MM-JJ`), vérifie que la date existe et que la fin suit le début. Une valeur refusée affiche son message sous le champ et le filtre est ignoré ; les autres restent appliqués.
- `SignalementDao::findAll()` ajoute les conditions avec des paramètres nommés (requête préparée), en plus des règles de visibilité : un visiteur ne voit toujours que les signalements approuvés.
- La carte affiche les points de la liste filtrée : mêmes filtres, mêmes droits.

### Historique des statuts

- Table `historique` : chaque changement de statut d'un signalement ou de sa mission, daté, avec son auteur (direction ou agent). `MissionDao` écrit les lignes dans la même transaction que le changement : attribuer (mission « attribuée » et signalement « en cours »), réattribuer (mission « attribuée »), commencer, clôturer (mission « clôturée » et signalement « résolu »), annuler (signalement « non traité »). Un changement refusé n'écrit rien.
- Le détail d'un signalement affiche son historique, du plus ancien au plus récent, à tous ceux qui le voient ; le nom de l'auteur n'est montré qu'aux agents et à la direction.
- Base existante : la table est nouvelle, il faut recréer la base (voir « repartir d'une base propre » dans l'installation).

### Ajouter une fonctionnalité

Pour une entité `xxx` :

1. `classes/modeles/xxx.class.php` : la classe métier.
2. `classes/modeles/xxx.dao.php` : la classe `XxxDao` qui fait les requêtes avec `Bd::getInstance()->getConnexion()`.
3. `classes/controllers/controller_xxx.class.php` : la classe `ControllerXxx extends Controller` et ses méthodes (`lister`, `afficher`…).
4. `templates/xxx/*.html.twig` : les vues (ex. `templates/xxx/lister.html.twig`, rendue avec `'xxx/lister.html.twig'`).
5. `composer dump-autoload` pour que les nouvelles classes soient trouvées.

La page est alors accessible via `index.php?controleur=xxx&methode=lister`.

## Installation avec XAMPP

Prérequis : [XAMPP](https://www.apachefriends.org/) avec PHP 8.1 ou plus (Apache et MySQL/MariaDB), [Composer](https://getcomposer.org/) et Git.

1. **Récupérer le projet** dans le dossier `htdocs` de XAMPP (par défaut `C:\xampp\htdocs`) :
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/Tot0o2/UrbainPact-Solo.git
   cd UrbainPact-Solo
   ```
2. **Installer les dépendances** (Twig) : `composer install`. Le dossier `vendor/` est créé ; il n'est pas versionné.
3. **Démarrer Apache et MySQL** depuis le panneau de contrôle XAMPP (boutons *Start*).
4. **Créer la base dans phpMyAdmin** : ouvrir http://localhost/phpmyadmin, onglet *Bases de données*, nom `urbainpact`, interclassement `utf8mb4_unicode_ci`, puis *Créer*.
5. **Importer les tables** : sélectionner la base `urbainpact` dans la colonne de gauche, onglet *Importer*, choisir `sql/schema.sql`, puis *Importer* (bouton en bas de page).
6. **Importer les données de test** (facultatif mais nécessaire pour les comptes et les tests) : même onglet *Importer*, avec `sql/donnees_test.sql`.
7. **Configurer l'accès à la base** : copier `config/config.example.json` en `config/config.json` et l'adapter (voir ci-dessous). Avec XAMPP installé par défaut, le modèle convient tel quel.
8. **Ouvrir le site** : http://localhost/UrbainPact-Solo/

Pour repartir d'une base propre (par exemple avant de lancer les tests) : dans phpMyAdmin, base `urbainpact`, onglet *Opérations*, *Supprimer la base de données*, puis refaire les étapes 4 à 6.

Sans XAMPP, en ligne de commande :

```bash
composer install
cp config/config.example.json config/config.json
mysql -u root -p -e "CREATE DATABASE urbainpact CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p urbainpact < sql/schema.sql
mysql -u root -p urbainpact < sql/donnees_test.sql
php -S localhost:8000          # puis ouvrir http://localhost:8000
```

### Fichier config/config.json

| Clé | Rôle | Valeur XAMPP par défaut |
|---|---|---|
| `bd.hote` | serveur MySQL | `localhost` |
| `bd.port` | port MySQL | `3306` |
| `bd.nom` | nom de la base | `urbainpact` |
| `bd.utilisateur` | compte MySQL | `root` |
| `bd.mot_de_passe` | mot de passe MySQL | vide |
| `app.nom` | nom affiché dans le site | `UrbainPact` |
| `app.debug` | mode debug de Twig ; `false` en production | `true` |

`config/config.json` contient les accès à la base : il est exclu du dépôt par `.gitignore`, seul le modèle `config.example.json` est versionné.

## Comptes de test

Créés par `sql/donnees_test.sql`, tous avec le mot de passe `motdepasse` :

| Email | Rôle |
|---|---|
| `direction@urbainpact.fr` | direction |
| `agent.voirie@urbainpact.fr` | agent (Équipe Voirie Nord) |
| `agent.lumiere@urbainpact.fr` | agent (Équipe Lumière) |
| `lea.martin@exemple.fr` | citoyen |
| `hugo.garcia@exemple.fr` | citoyen |
| `ines.bernard@exemple.fr` | citoyen |

Un visiteur peut aussi créer son propre compte citoyen avec le lien « Inscription ».

## Tests

Les tests sont des scripts PHP à assertions, lancés depuis la racine du projet ; chacun affiche `OK` s'il réussit, sinon il s'arrête sur l'assertion qui échoue. Ils travaillent sur la base de test : la recréer avant de les lancer (voir « repartir d'une base propre » dans l'installation).

| Script | Ce qu'il vérifie | Besoin |
|---|---|---|
| `tests/test_validator.php` | la classe `Validator` | rien (ni base ni site) |
| `tests/test_dao.php` | les DAO | la base |
| `tests/test_connexion.php` | connexion, rôles, inscription | le site lancé |
| `tests/test_signalement.php` | CRUD des signalements et droits | le site lancé |
| `tests/test_photo.php` | envoi des photos, contrôles, droits | le site lancé avec des envois de 6 Mo permis (voir ci-dessous) |
| `tests/test_vote.php` | vote, score, tri par priorité, droits | le site lancé |
| `tests/test_equipe.php` | CRUD des équipes, compétences, agents, droits | le site lancé |
| `tests/test_mission.php` | attribution, réattribution, annulation, droits | le site lancé |
| `tests/test_suivi.php` | suivi des missions par les agents | le site lancé |
| `tests/test_filtres_historique.php` | filtres de la liste, historique des statuts | le site lancé |
| `tests/test_securite.php` | correctifs de l'audit de sécurité | le site lancé |
| `tests/test_fichiers_proteges.php` | fichiers sensibles bloqués par les `.htaccess` | le site lancé avec Apache (XAMPP), pas `php -S` |

Commande : `php -d zend.assertions=1 tests/test_xxx.php [URL du site]`. Les tests HTTP visent `http://localhost:8000` par défaut (site lancé avec `php -S localhost:8000`) ; avec XAMPP, donner l'URL du site, par exemple :

```bash
php -d zend.assertions=1 tests/test_connexion.php http://localhost/UrbainPact-Solo
```

Pour `test_photo.php` avec le serveur intégré : `php -d upload_max_filesize=6M -d post_max_size=8M -S localhost:8000` (avec XAMPP, régler ces deux valeurs dans `php.ini`).

## Documentation Doxygen

Chaque fichier, classe, attribut et méthode est commenté au format Doxygen (`/** … */`, `@param`, `@return`, `@throws`). La documentation HTML générée est **versionnée dans `docs/html/`** pour être consultable directement depuis le dépôt cloné : ouvrir `docs/html/index.html` dans un navigateur. Elle reprend ce README en page d'accueil, puis la liste des classes, des fichiers et leurs diagrammes d'héritage.

Pour la régénérer après une modification du code (installer [Doxygen](https://www.doxygen.nl/download.html)) :

```bash
doxygen Doxyfile   # depuis la racine du projet, remplace docs/html/
```

Doxygen signale tout élément non commenté (`WARN_IF_UNDOCUMENTED`) : la génération ne doit afficher aucun avertissement, à part celui sur la traduction française de Doxygen. Le diagramme de classes Mermaid de ce README s'affiche sur GitHub ; dans la doc Doxygen, il apparaît sous forme de texte, et les diagrammes d'héritage de Doxygen le complètent.

## Déploiement sur Lakartxela

Le serveur Lakartxela de l'IUT fait tourner Apache, PHP et MySQL, avec phpMyAdmin. Adresses et identifiants sont ceux fournis par l'IUT.

1. **Préparer les fichiers en local** : `composer install` pour avoir un dossier `vendor/` complet (Composer n'est pas forcément disponible sur le serveur).
2. **Créer la base** dans le phpMyAdmin de Lakartxela (ou utiliser la base attribuée), puis importer `sql/schema.sql` et `sql/donnees_test.sql` comme à l'étape 5 et 6 de l'installation.
3. **Écrire `config/config.json`** avec les accès MySQL de Lakartxela, et `"debug": false`.
4. **Envoyer les fichiers** dans le dossier web de son compte (par SFTP, par exemple avec FileZilla ou WinSCP) : tout le projet, `vendor/` et `config/config.json` compris. Inutile d'envoyer `.git/`, `tests/` et `docs/`.
5. **Vérifier les droits** : le dossier `uploads/` doit être accessible en écriture par Apache (photos envoyées). Les fichiers `.htaccess`, `uploads/.htaccess` et `config/.htaccess` doivent être présents : ils interdisent l'accès direct aux photos, à `config/config.json` (qui contient le mot de passe MySQL), aux scripts SQL et aux tests (qui modifient la base). Vérifier depuis son PC : `php -d zend.assertions=1 tests/test_fichiers_proteges.php http://…/adresse-du-site` doit afficher OK.
6. **Tester** l'adresse du site sur Lakartxela, se connecter avec un compte de test et parcourir chaque rôle.
