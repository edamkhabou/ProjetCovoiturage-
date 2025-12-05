-- ================================================
-- Migration: Ajout des champs role et statut pour l'administration
-- ================================================

USE covoiturage;

-- Ajouter le champ role (admin ou utilisateur)
ALTER TABLE utilisateurs 
ADD COLUMN role ENUM('utilisateur', 'admin') DEFAULT 'utilisateur' AFTER mdp;

-- Ajouter le champ statut (actif ou bloqué)
ALTER TABLE utilisateurs 
ADD COLUMN statut ENUM('actif', 'bloque') DEFAULT 'actif' AFTER role;

-- Renommer date_creation en date_inscription pour plus de clarté
ALTER TABLE utilisateurs 
CHANGE date_creation date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Créer un index sur le statut pour améliorer les performances
ALTER TABLE utilisateurs 
ADD INDEX idx_statut (statut);

-- Créer un index sur le role
ALTER TABLE utilisateurs 
ADD INDEX idx_role (role);

-- ================================================
-- Créer un compte administrateur par défaut
-- ================================================
-- Mot de passe: admin123
INSERT INTO utilisateurs (nom, prenom, email, tel, mdp, role, statut) 
VALUES ('Admin', 'Super', 'admin@covoiturage.com', '0600000000', '$2y$10$YourHashedPasswordHere', 'admin', 'actif')
ON DUPLICATE KEY UPDATE role = 'admin';

-- Ou mettre à jour un utilisateur existant en admin (par exemple Adam Khabou)
UPDATE utilisateurs 
SET role = 'admin' 
WHERE email = 'adamkhabou719@gmail.com';

-- ================================================
-- Vérification
-- ================================================

-- Afficher la structure mise à jour
DESCRIBE utilisateurs;

-- Afficher les administrateurs
SELECT id, nom, prenom, email, role, statut 
FROM utilisateurs 
WHERE role = 'admin';

-- Message de confirmation
SELECT 'Migration terminée avec succès!' as message,
       (SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin') as nb_admins,
       (SELECT COUNT(*) FROM utilisateurs WHERE statut = 'actif') as nb_actifs,
       (SELECT COUNT(*) FROM utilisateurs WHERE statut = 'bloque') as nb_bloques;
