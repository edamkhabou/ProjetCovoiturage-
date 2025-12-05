-- ================================================
-- Script de création de la base de données Covoiturage
-- ================================================

-- Suppression de la base si elle existe déjà (optionnel)
-- DROP DATABASE IF EXISTS covoiturage;

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS covoiturage CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- Utiliser la base de données
USE covoiturage;

-- ================================================
-- Table: utilisateurs
-- ================================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT(11) NOT NULL AUTO_INCREMENT,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    tel VARCHAR(20) DEFAULT NULL,
    genre TINYINT(1) DEFAULT NULL COMMENT '0=Femme, 1=Homme',
    mdp VARCHAR(255) NOT NULL COMMENT 'Mot de passe hashé',
    nickname VARCHAR(50) DEFAULT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY unique_email (email),
    KEY idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ================================================
-- Table: trajets
-- ================================================
CREATE TABLE IF NOT EXISTS trajets (
    id INT(11) NOT NULL AUTO_INCREMENT,
    conducteur_id INT(11) NOT NULL,
    ville_depart VARCHAR(100) NOT NULL,
    ville_arrivee VARCHAR(100) NOT NULL,
    date_depart DATETIME NOT NULL,
    heure_depart TIME NOT NULL,
    places_disponibles INT(11) NOT NULL,
    prix_par_place DECIMAL(10,2) NOT NULL,
    description TEXT,
    type_vehicule VARCHAR(50) DEFAULT NULL,
    modele_vehicule VARCHAR(100) DEFAULT NULL,
    duree_estimee VARCHAR(20) DEFAULT NULL COMMENT 'Format: 2h 30min',
    distance_km INT(11) DEFAULT NULL,
    statut ENUM('actif', 'complet', 'annule', 'termine') DEFAULT 'actif',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_conducteur (conducteur_id),
    KEY idx_depart (ville_depart),
    KEY idx_arrivee (ville_arrivee),
    KEY idx_date (date_depart),
    KEY idx_statut (statut),
    FOREIGN KEY (conducteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ================================================
-- Table: reservations
-- ================================================
CREATE TABLE IF NOT EXISTS reservations (
    id INT(11) NOT NULL AUTO_INCREMENT,
    trajet_id INT(11) NOT NULL,
    passager_id INT(11) NOT NULL,
    nombre_places INT(11) NOT NULL DEFAULT 1,
    prix_total DECIMAL(10,2) NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'annulee', 'terminee') DEFAULT 'en_attente',
    message TEXT COMMENT 'Message du passager au conducteur',
    date_reservation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_trajet (trajet_id),
    KEY idx_passager (passager_id),
    KEY idx_statut (statut),
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,
    FOREIGN KEY (passager_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ================================================
-- Table: avis (évaluations)
-- ================================================
CREATE TABLE IF NOT EXISTS avis (
    id INT(11) NOT NULL AUTO_INCREMENT,
    trajet_id INT(11) NOT NULL,
    evaluateur_id INT(11) NOT NULL COMMENT 'Utilisateur qui donne l avis',
    evalue_id INT(11) NOT NULL COMMENT 'Utilisateur qui reçoit l avis',
    note INT(1) NOT NULL COMMENT 'Note de 1 à 5',
    commentaire TEXT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_trajet (trajet_id),
    KEY idx_evaluateur (evaluateur_id),
    KEY idx_evalue (evalue_id),
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (evalue_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT check_note CHECK (note >= 1 AND note <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ================================================
-- Table: messages
-- ================================================
CREATE TABLE IF NOT EXISTS messages (
    id INT(11) NOT NULL AUTO_INCREMENT,
    expediteur_id INT(11) NOT NULL,
    destinataire_id INT(11) NOT NULL,
    trajet_id INT(11) DEFAULT NULL,
    message TEXT NOT NULL,
    lu TINYINT(1) DEFAULT 0 COMMENT '0=Non lu, 1=Lu',
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_expediteur (expediteur_id),
    KEY idx_destinataire (destinataire_id),
    KEY idx_trajet (trajet_id),
    KEY idx_lu (lu),
    FOREIGN KEY (expediteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ================================================
-- Insertion de données de test (optionnel)
-- ================================================

-- Utilisateurs de test (mots de passe: test123)
INSERT INTO utilisateurs (nom, prenom, email, tel, genre, mdp, nickname) VALUES
('Dupont', 'Marie', 'marie.dupont@example.com', '0612345678', 0, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marie'),
('Martin', 'Pierre', 'pierre.martin@example.com', '0623456789', 1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pierre'),
('Bernard', 'Sophie', 'sophie.bernard@example.com', '0634567890', 0, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sophie'),
('Rousseau', 'Lucas', 'lucas.rousseau@example.com', '0645678901', 1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lucas'),
('Leroy', 'Camille', 'camille.leroy@example.com', '0656789012', 0, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Camille'),
('Moreau', 'Thomas', 'thomas.moreau@example.com', '0667890123', 1, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Thomas');

-- Trajets de test
INSERT INTO trajets (conducteur_id, ville_depart, ville_arrivee, date_depart, heure_depart, places_disponibles, prix_par_place, description, type_vehicule, modele_vehicule, duree_estimee, distance_km, statut) VALUES
(1, 'Paris', 'Lyon', '2025-11-08 14:00:00', '14:00:00', 2, 15.00, 'Trajet direct sans arrêt. Départ du centre de Paris.', 'Citadine', 'Renault Clio', '4h 30min', 465, 'actif'),
(2, 'Marseille', 'Nice', '2025-11-09 08:00:00', '08:00:00', 3, 20.00, 'Trajet matinal le long de la côte. Ambiance détendue.', 'Berline', 'Peugeot 308', '2h 30min', 200, 'actif'),
(3, 'Toulouse', 'Bordeaux', '2025-11-08 16:00:00', '16:00:00', 2, 12.00, 'Trajet régulier, je fais ce trajet toutes les semaines.', 'Citadine', 'Citroën C3', '2h 30min', 245, 'actif'),
(4, 'Lille', 'Bruxelles', '2025-11-09 10:00:00', '10:00:00', 3, 18.00, 'Trajet international. Passeport requis.', 'Berline', 'Volkswagen Golf', '1h 30min', 120, 'actif'),
(5, 'Paris', 'Strasbourg', '2025-11-10 07:00:00', '07:00:00', 2, 25.00, 'Départ tôt le matin. Véhicule confortable pour longue distance.', 'Berline', 'Audi A4', '5h 00min', 490, 'actif'),
(6, 'Nantes', 'Rennes', '2025-11-08 18:00:00', '18:00:00', 3, 10.00, 'Trajet de fin de journée. Musique autorisée.', 'Compacte', 'Ford Focus', '1h 30min', 110, 'actif');

-- ================================================
-- Vérification de la création
-- ================================================

-- Afficher les tables créées
SHOW TABLES;

-- Afficher le nombre d'utilisateurs
SELECT COUNT(*) as nb_utilisateurs FROM utilisateurs;

-- Afficher le nombre de trajets
SELECT COUNT(*) as nb_trajets FROM trajets;

-- Afficher un résumé
SELECT 
    'Base de données créée avec succès!' as message,
    (SELECT COUNT(*) FROM utilisateurs) as utilisateurs,
    (SELECT COUNT(*) FROM trajets) as trajets,
    (SELECT COUNT(*) FROM reservations) as reservations,
    (SELECT COUNT(*) FROM avis) as avis,
    (SELECT COUNT(*) FROM messages) as messages;
