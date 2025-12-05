<?php
/**
 * Traitement des actions administratives
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

$currentUser = getCurrentUser();

// Vérifier que l'utilisateur est administrateur
if ($currentUser['role'] !== 'admin') {
    header('Location: accueil.php');
    exit();
}

// Récupérer l'action et l'ID
$action = isset($_GET['action']) ? $_GET['action'] : '';
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0 || !$action) {
    header('Location: admin.php?error=parametres_invalides');
    exit();
}

// Empêcher l'admin de se bloquer/supprimer lui-même
if ($user_id == $currentUser['id']) {
    header('Location: admin.php?error=action_non_autorisee');
    exit();
}

try {
    $conn = getConnection();
    
    // Vérifier que l'utilisateur existe
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        closeConnection($conn);
        header('Location: admin.php?error=utilisateur_introuvable');
        exit();
    }
    
    switch ($action) {
        case 'bloquer':
            // Bloquer l'utilisateur
            $stmt = $conn->prepare("UPDATE utilisateurs SET statut = 'bloque' WHERE id = ?");
            $stmt->execute([$user_id]);
            
            closeConnection($conn);
            header('Location: admin.php?success=utilisateur_bloque');
            exit();
            
        case 'debloquer':
            // Débloquer l'utilisateur
            $stmt = $conn->prepare("UPDATE utilisateurs SET statut = 'actif' WHERE id = ?");
            $stmt->execute([$user_id]);
            
            closeConnection($conn);
            header('Location: admin.php?success=utilisateur_debloque');
            exit();
            
        case 'supprimer':
            // Supprimer toutes les données de l'utilisateur
            
            // 1. Supprimer les avis donnés par l'utilisateur
            $stmt = $conn->prepare("DELETE FROM avis WHERE evaluateur_id = ?");
            $stmt->execute([$user_id]);
            
            // 2. Supprimer les avis reçus par l'utilisateur
            $stmt = $conn->prepare("DELETE FROM avis WHERE evalue_id = ?");
            $stmt->execute([$user_id]);
            
            // 3. Supprimer les messages envoyés
            $stmt = $conn->prepare("DELETE FROM messages WHERE expediteur_id = ?");
            $stmt->execute([$user_id]);
            
            // 4. Supprimer les messages reçus
            $stmt = $conn->prepare("DELETE FROM messages WHERE destinataire_id = ?");
            $stmt->execute([$user_id]);
            
            // 5. Supprimer les réservations en tant que passager
            $stmt = $conn->prepare("DELETE FROM reservations WHERE passager_id = ?");
            $stmt->execute([$user_id]);
            
            // 6. Supprimer les réservations liées aux trajets du conducteur
            $stmt = $conn->prepare("DELETE FROM reservations WHERE trajet_id IN (SELECT id FROM trajets WHERE conducteur_id = ?)");
            $stmt->execute([$user_id]);
            
            // 7. Supprimer les trajets
            $stmt = $conn->prepare("DELETE FROM trajets WHERE conducteur_id = ?");
            $stmt->execute([$user_id]);
            
            // 8. Supprimer l'utilisateur
            $stmt = $conn->prepare("DELETE FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            
            closeConnection($conn);
            header('Location: admin.php?success=utilisateur_supprime');
            exit();
            
        default:
            closeConnection($conn);
            header('Location: admin.php?error=action_invalide');
            exit();
    }
    
} catch (PDOException $e) {
    if (isset($conn)) {
        closeConnection($conn);
    }
    header('Location: admin.php?error=erreur_traitement');
    exit();
}
?>
