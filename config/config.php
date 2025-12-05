<?php
/**
 * Configuration générale du site
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration du site
define('SITE_NAME', 'Covoiturage');
define('SITE_URL', 'http://localhost/test/ProjetCovoiturage');
define('SITE_EMAIL', 'contact@covoiturage.com');

// Chemins
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

// Fuseau horaire
date_default_timezone_set('Europe/Paris');

// Affichage des erreurs (à désactiver en production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inclure le fichier de base de données
require_once ROOT_PATH . '/config/database.php';
?>
