<?php
/**
 * Déconnexion de l'utilisateur
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../../auth.php';

// Déconnecter l'utilisateur
logoutUser();

// Rediriger vers la page de connexion
header('Location: login.php');
exit();
?>
