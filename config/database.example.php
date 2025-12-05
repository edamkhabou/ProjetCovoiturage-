<?php
/**
 * Configuration de la base de données - EXAMPLE FILE
 * Copy this file to database.php and update with your credentials
 */

// Définir les constantes de connexion
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'covoiturage');

// Créer la connexion
function getConnection() {
    try {
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS
        );
        
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        return $conn;
    } catch(PDOException $e) {
        die("Erreur de connexion: " . $e->getMessage());
    }
}

function closeConnection(&$conn) {
    $conn = null;
}
?>
