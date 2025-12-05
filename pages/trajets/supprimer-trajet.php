<?php
/**
 * Script de suppression de trajet
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier la connexion
requireLogin('../auth/login.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: mes-trajets.php');
    exit();
}

$trajet_id = (int)$_GET['id'];
$currentUser = getCurrentUser();

try {
    $conn = getConnection();
    
    // Vérifier que le trajet appartient à l'utilisateur
    $stmt = $conn->prepare("SELECT * FROM trajets WHERE id = ? AND conducteur_id = ?");
    $stmt->execute([$trajet_id, $currentUser['id']]);
    $trajet = $stmt->fetch();
    
    if (!$trajet) {
        closeConnection($conn);
        header('Location: mes-trajets.php');
        exit();
    }
    
    // Vérifier s'il y a des réservations actives
    $stmt = $conn->prepare("SELECT COUNT(*) as nb FROM reservations WHERE trajet_id = ? AND statut != 'annulee'");
    $stmt->execute([$trajet_id]);
    $result = $stmt->fetch();
    
    if ($result['nb'] > 0) {
        // Ne pas supprimer, juste annuler le trajet
        $stmt = $conn->prepare("UPDATE trajets SET statut = 'annule' WHERE id = ?");
        $stmt->execute([$trajet_id]);
        
        // Annuler toutes les réservations
        $stmt = $conn->prepare("UPDATE reservations SET statut = 'annulee' WHERE trajet_id = ?");
        $stmt->execute([$trajet_id]);
    } else {
        // Pas de réservations, on peut supprimer
        $stmt = $conn->prepare("DELETE FROM trajets WHERE id = ?");
        $stmt->execute([$trajet_id]);
    }
    
    closeConnection($conn);
    header('Location: mes-trajets.php?success=trajet_supprime');
    exit();
    
} catch (PDOException $e) {
    header('Location: mes-trajets.php?error=suppression_echouee');
    exit();
}
?>
