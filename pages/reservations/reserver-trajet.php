    <?php
/**
 * Script de réservation de trajet
 */
require_once __DIR__ . '/../../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../accueil.php');
    exit();
}

$trajet_id = isset($_POST['trajet_id']) ? (int)$_POST['trajet_id'] : 0;
$nombre_places = isset($_POST['nombre_places']) ? (int)$_POST['nombre_places'] : 0;

// Vérifier si l'utilisateur est connecté ou invité
$currentUser = getCurrentUser();
$is_guest = !$currentUser;

// Si c'est un invité, créer un compte temporaire
$guest_user_id = null;
if ($is_guest) {
    $guest_nom = trim($_POST['guest_nom'] ?? '');
    $guest_email = trim($_POST['guest_email'] ?? '');
    $guest_tel = trim($_POST['guest_tel'] ?? '');
    $guest_password = $_POST['guest_password'] ?? '';
    
    if (empty($guest_nom) || empty($guest_email) || empty($guest_tel) || empty($guest_password)) {
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=informations_manquantes');
        exit();
    }
    
    // Validation du mot de passe
    if (strlen($guest_password) < 6) {
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=mot_de_passe_trop_court');
        exit();
    }
    
    try {
        $conn = getConnection();
        
        // Vérifier si l'email existe déjà
        $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$guest_email]);
        $existing_user = $stmt->fetch();
        
        if ($existing_user) {
            // Un compte existe déjà avec cet email
            closeConnection($conn);
            header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=email_existe_deja');
            exit();
        } else {
            // Créer un nouveau compte avec le mot de passe choisi
            $parts = explode(' ', $guest_nom, 2);
            $prenom = $parts[0];
            $nom = isset($parts[1]) ? $parts[1] : $parts[0];
            $hashed_password = password_hash($guest_password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                INSERT INTO utilisateurs (nom, prenom, email, tel, mdp, nickname) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nom, $prenom, $guest_email, $guest_tel, $hashed_password, $prenom]);
            $guest_user_id = $conn->lastInsertId();
        }
        
        closeConnection($conn);
        
    } catch (PDOException $e) {
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=erreur_creation_compte');
        exit();
    }
}

$user_id = $is_guest ? $guest_user_id : $currentUser['id'];

// Validation
if ($trajet_id <= 0 || $nombre_places <= 0) {
    header('Location: ../../accueil.php?error=donnees_invalides');
    exit();
}

try {
    $conn = getConnection();
    
    // Récupérer les infos du trajet
    $stmt = $conn->prepare("SELECT * FROM trajets WHERE id = ?");
    $stmt->execute([$trajet_id]);
    $trajet = $stmt->fetch();
    
    if (!$trajet) {
        closeConnection($conn);
        header('Location: ../../accueil.php?error=trajet_introuvable');
        exit();
    }
    
    // Vérifications
    $date_depart = new DateTime($trajet['date_depart']);
    if ($date_depart < new DateTime()) {
        closeConnection($conn);
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=trajet_passe');
        exit();
    }
    
    if ($trajet['conducteur_id'] == $user_id) {
        closeConnection($conn);
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=propre_trajet');
        exit();
    }
    
    if ($trajet['statut'] !== 'actif') {
        closeConnection($conn);
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=trajet_non_disponible');
        exit();
    }
    
    if ($trajet['places_disponibles'] < $nombre_places) {
        closeConnection($conn);
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=pas_assez_places');
        exit();
    }
    
    // Vérifier si l'utilisateur a déjà une réservation active
    $stmt = $conn->prepare("
        SELECT * FROM reservations 
        WHERE trajet_id = ? AND passager_id = ? AND statut != 'annulee'
    ");
    $stmt->execute([$trajet_id, $user_id]);
    if ($stmt->fetch()) {
        closeConnection($conn);
        header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=deja_reserve');
        exit();
    }
    
    // Calculer le prix total
    $prix_total = $trajet['prix_par_place'] * $nombre_places;
    
    // Créer la réservation avec statut "en_attente"
    $stmt = $conn->prepare("
        INSERT INTO reservations (trajet_id, passager_id, nombre_places, prix_total, statut, date_reservation)
        VALUES (?, ?, ?, ?, 'en_attente', NOW())
    ");
    $stmt->execute([$trajet_id, $user_id, $nombre_places, $prix_total]);
    
    // Décrémenter les places disponibles
    $stmt = $conn->prepare("
        UPDATE trajets 
        SET places_disponibles = places_disponibles - ? 
        WHERE id = ?
    ");
    $stmt->execute([$nombre_places, $trajet_id]);
    
    // Vérifier si le trajet est complet
    $stmt = $conn->prepare("SELECT places_disponibles FROM trajets WHERE id = ?");
    $stmt->execute([$trajet_id]);
    $updated_trajet = $stmt->fetch();
    
    if ($updated_trajet && $updated_trajet['places_disponibles'] == 0) {
        $stmt = $conn->prepare("UPDATE trajets SET statut = 'complet' WHERE id = ?");
        $stmt->execute([$trajet_id]);
    }
    
    closeConnection($conn);
    
    // Redirection selon le type d'utilisateur
    if ($is_guest) {
        header('Location: ../../accueil.php?success=reservation_reussie_guest');
    } else {
        header('Location: mes-reservations.php?success=reservation_reussie');
    }
    exit();
    
} catch (PDOException $e) {
    header('Location: ../trajets/trajet-details.php?id=' . $trajet_id . '&error=erreur_reservation');
    exit();
}
?>
