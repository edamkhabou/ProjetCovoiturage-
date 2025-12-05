<?php
/**
 * Script d'annulation de réservation
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier la connexion
requireLogin('../auth/login.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: mes-reservations.php');
    exit();
}

$reservation_id = (int)$_GET['id'];
$currentUser = getCurrentUser();

try {
    $conn = getConnection();
    
    // Vérifier que la réservation appartient à l'utilisateur
    $stmt = $conn->prepare("
        SELECT r.*, t.places_disponibles, t.date_depart 
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        WHERE r.id = ? AND r.passager_id = ?
    ");
    $stmt->execute([$reservation_id, $currentUser['id']]);
    $reservation = $stmt->fetch();
    
    if (!$reservation) {
        closeConnection($conn);
        header('Location: mes-reservations.php');
        exit();
    }
    
    // Vérifier que la réservation n'est pas déjà annulée
    if ($reservation['statut'] === 'annulee') {
        closeConnection($conn);
        header('Location: mes-reservations.php');
        exit();
    }
    
    // Vérifier que le trajet n'est pas déjà passé
    $date_depart = new DateTime($reservation['date_depart']);
    if ($date_depart < new DateTime()) {
        closeConnection($conn);
        header('Location: mes-reservations.php?error=trajet_passe');
        exit();
    }
    
    // Annuler la réservation
    $stmt = $conn->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = ?");
    $stmt->execute([$reservation_id]);
    
    // Remettre les places disponibles
    $stmt = $conn->prepare("
        UPDATE trajets 
        SET places_disponibles = places_disponibles + ? 
        WHERE id = ?
    ");
    $stmt->execute([$reservation['nombre_places'], $reservation['trajet_id']]);
    
    closeConnection($conn);
    header('Location: mes-reservations.php?success=reservation_annulee');
    exit();
    
} catch (PDOException $e) {
    header('Location: mes-reservations.php?error=annulation_echouee');
    exit();
}
?>
