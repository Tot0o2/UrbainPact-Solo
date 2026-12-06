-- Encodage du fichier : à garder pour que les accents arrivent intacts
SET NAMES utf8mb4;
-- Jeu de données de test, à charger après schema.sql sur une base vide.
-- Tous les comptes ont le mot de passe : motdepasse
INSERT INTO categorie (id, libelle) VALUES
  (1, 'Voirie'), (2, 'Éclairage public'), (3, 'Propreté'),
  (4, 'Espaces verts'), (5, 'Mobilier urbain');

INSERT INTO equipe (id, nom, service) VALUES
  (1, 'Équipe Voirie Nord', 'Voirie'),
  (2, 'Équipe Lumière', 'Éclairage'),
  (3, 'Équipe Cadre de vie', 'Propreté et espaces verts');

INSERT INTO competence (equipe_id, categorie_id) VALUES
  (1, 1), (1, 5), (2, 2), (3, 3), (3, 4);

INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, ville, role) VALUES
  (1, 'Etxeberri', 'Maite', 'direction@urbainpact.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Bayonne', 'direction'),
  (2, 'Durand', 'Paul', 'agent.voirie@urbainpact.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Bayonne', 'agent'),
  (3, 'Lafitte', 'Sophie', 'agent.lumiere@urbainpact.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Bayonne', 'agent'),
  (4, 'Martin', 'Léa', 'lea.martin@exemple.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Bayonne', 'citoyen'),
  (5, 'Garcia', 'Hugo', 'hugo.garcia@exemple.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Anglet', 'citoyen'),
  (6, 'Bernard', 'Inès', 'ines.bernard@exemple.fr', '$2y$10$CXOAJyO1VRpll64gvqJ6JOBFmVdl/aNVnV5VcPkuopRG5ZQyANJSK', 'Bayonne', 'citoyen');

INSERT INTO agent (utilisateur_id, equipe_id) VALUES (2, 1), (3, 2);

INSERT INTO signalement (id, titre, description, latitude, longitude, statut, approuve, utilisateur_id, categorie_id) VALUES
  (1, 'Nid-de-poule rue d''Espagne', 'Trou profond devant le numéro 12, dangereux pour les vélos.', 43.490200, -1.476100, 'en_cours', TRUE, 4, 1),
  (2, 'Lampadaire éteint', 'Le lampadaire du quai est éteint depuis une semaine.', 43.492500, -1.472300, 'non_traite', TRUE, 5, 2),
  (3, 'Dépôt sauvage', 'Sacs poubelles et encombrants abandonnés près du parc.', 43.488700, -1.469800, 'non_traite', TRUE, 6, 3),
  (4, 'Banc cassé', 'Planche du banc arrachée place Paul-Bert.', 43.489900, -1.473900, 'resolu', TRUE, 4, 5),
  (5, 'Haie qui déborde', 'La haie empiète sur le trottoir, passage impossible en poussette.', 43.486400, -1.480200, 'non_traite', FALSE, 5, 4);
UPDATE signalement SET date_resolution = NOW() WHERE id = 4;

-- les triggers mettent nb_votes à jour
INSERT INTO vote (valeur, utilisateur_id, signalement_id) VALUES
  (1, 5, 1), (1, 6, 1), (1, 4, 2), (1, 6, 2), (-1, 4, 3), (1, 5, 3);

INSERT INTO mission (statut, date_cloture, signalement_id, equipe_id, utilisateur_id) VALUES
  ('en_cours', NULL, 1, 1, 1),
  ('cloturee', NOW(), 4, 1, 1);

-- le passé des deux missions ci-dessus, dans l'ordre
INSERT INTO historique (objet, statut, date_changement, signalement_id, utilisateur_id) VALUES
  ('mission', 'attribuee', NOW() - INTERVAL 5 DAY, 4, 1),
  ('signalement', 'en_cours', NOW() - INTERVAL 5 DAY, 4, 1),
  ('mission', 'en_cours', NOW() - INTERVAL 4 DAY, 4, 2),
  ('mission', 'cloturee', NOW(), 4, 2),
  ('signalement', 'resolu', NOW(), 4, 2),
  ('mission', 'attribuee', NOW() - INTERVAL 2 DAY, 1, 1),
  ('signalement', 'en_cours', NOW() - INTERVAL 2 DAY, 1, 1),
  ('mission', 'en_cours', NOW() - INTERVAL 1 DAY, 1, 2);
