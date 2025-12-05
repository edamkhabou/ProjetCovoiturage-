<?php
/**
 * Gestion des réservations par le conducteur (confirmer ou annuler)
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

// Récupérer les paramètres
$action = $_GET['action'] ?? '';
$reservation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$trajet_id = isset($_GET['trajet']) ? (int)$_GET['trajet'] : 0;
$currentUser = getCurrentUser();

// Validation
if (!in_array($action, ['confirmer', 'annuler']) || $reservation_id <= 0 || $trajet_id <= 0) {
    header('Location: accueil.php?error=parametres_invalides');
    exit();
}

try {
    $conn = getConnection();
    
    // Récupérer la réservation avec les infos du trajet
    $stmt = $conn->prepare("
        SELECT r.*, t.conducteur_id, t.places_disponibles
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        WHERE r.id = ? AND r.trajet_id = ?
    ");
    $stmt->execute([$reservation_id, $trajet_id]);
    $reservation = $stmt->fetch();
    
    if (!$reservation) {
        closeConnection($conn);
        header('Location: trajet-details.php?id=' . $trajet_id . '&error=reservation_introuvable');
        exit();
    }
    
    // Vérifier que l'utilisateur est bien le conducteur
    if ($reservation['conducteur_id'] != $currentUser['id']) {
        closeConnection($conn);
        header('Location: trajet-details.php?id=' . $trajet_id . '&error=non_autorise');
        exit();
    }
    
    // Traiter l'action
    if ($action === 'confirmer') {
        // Confirmer la réservation
        if ($reservation['statut'] === 'en_attente') {
            $stmt = $conn->prepare("
                UPDATE reservations 
                SET statut = 'confirmee' 
                WHERE id = ?
            ");
            $stmt->execute([$reservation_id]);
            
            closeConnection($conn);
            header('Location: trajet-details.php?id=' . $trajet_id . '&success=reservation_confirmee');
            exit();
        } else {
            closeConnection($conn);
            header('Location: trajet-details.php?id=' . $trajet_id . '&error=statut_invalide');
            exit();
        }
        
    } elseif ($action === 'annuler') {
        // Annuler la réservation et restaurer les places
        if (in_array($reservation['statut'], ['en_attente', 'confirmee'])) {
            // Annuler la réservation
            $stmt = $conn->prepare("
                UPDATE reservations 
                SET statut = 'annulee' 
                WHERE id = ?
            ");
            $stmt->execute([$reservation_id]);
            
            // Restaurer les places disponibles
            $stmt = $conn->prepare("
                UPDATE trajets 
                SET places_disponibles = places_disponibles + ?,
                    statut = CASE 
                        WHEN statut = 'complet' THEN 'actif' 
                        ELSE statut 
                    END
                WHERE id = ?
            ");
            $stmt->execute([$reservation['nombre_places'], $trajet_id]);
            
            closeConnection($conn);
            header('Location: trajet-details.php?id=' . $trajet_id . '&success=reservation_annulee');
            exit();
        } else {
            closeConnection($conn);
            header('Location: trajet-details.php?id=' . $trajet_id . '&error=statut_invalide');
            exit();
        }
    }
    
} catch (PDOException $e) {
    header('Location: trajet-details.php?id=' . $trajet_id . '&error=erreur_traitement');
    exit();
}
?>
