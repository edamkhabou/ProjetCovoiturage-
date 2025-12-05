<?php
/**
 * Page - Détails du trajet
 */
require_once __DIR__ . '/../../auth.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: accueil.php');
    exit();
}

$trajet_id = (int)$_GET['id'];
$currentUser = isLoggedIn() ? getCurrentUser() : null;

// Messages de succès/erreur
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'reservation_confirmee':
            $success_message = 'Réservation confirmée avec succès !';
            break;
        case 'reservation_annulee':
            $success_message = 'Réservation annulée. Les places ont été restaurées.';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'reservation_introuvable':
            $error_message = 'Réservation introuvable.';
            break;
        case 'non_autorise':
            $error_message = 'Vous n\'êtes pas autorisé à effectuer cette action.';
            break;
        case 'statut_invalide':
            $error_message = 'Cette réservation ne peut pas être modifiée.';
            break;
        case 'erreur_traitement':
            $error_message = 'Une erreur est survenue lors du traitement.';
            break;
    }
}

// Récupérer les détails du trajet
try {
    $conn = getConnection();
    
    $stmt = $conn->prepare("
        SELECT 
            t.*,
            u.prenom as conducteur_prenom,
            u.nom as conducteur_nom,
            u.tel as conducteur_tel,
            u.email as conducteur_email
        FROM trajets t
        JOIN utilisateurs u ON t.conducteur_id = u.id
        WHERE t.id = ?
    ");
    $stmt->execute([$trajet_id]);
    $trajet = $stmt->fetch();
    
    if (!$trajet) {
        closeConnection($conn);
        header('Location: accueil.php');
        exit();
    }
    
    // Récupérer les réservations existantes
    $stmt = $conn->prepare("
        SELECT 
            r.*,
            u.prenom,
            u.nom
        FROM reservations r
        JOIN utilisateurs u ON r.passager_id = u.id
        WHERE r.trajet_id = ? AND r.statut != 'annulee'
        ORDER BY r.date_reservation DESC
    ");
    $stmt->execute([$trajet_id]);
    $reservations = $stmt->fetchAll();
    
    // Vérifier si l'utilisateur a déjà une réservation
    $user_has_reservation = false;
    if ($currentUser) {
        foreach ($reservations as $res) {
            if ($res['passager_id'] == $currentUser['id']) {
                $user_has_reservation = true;
                break;
            }
        }
    }
    
    // Récupérer la note moyenne du conducteur
    $stmt_avis = $conn->prepare("
        SELECT AVG(note) as moyenne, COUNT(*) as total
        FROM avis 
        WHERE evalue_id = ?
    ");
    $stmt_avis->execute([$trajet['conducteur_id']]);
    $stats_avis = $stmt_avis->fetch();
    $note_moyenne = $stats_avis['moyenne'] ? round($stats_avis['moyenne'], 1) : 0;
    $total_avis = $stats_avis['total'];
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    die('Erreur lors de la récupération du trajet.');
}

$date = new DateTime($trajet['date_depart']);
$is_past = $date < new DateTime();
$is_owner = $currentUser && $currentUser['id'] == $trajet['conducteur_id'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du trajet - Covoiturage</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
            text-decoration: none;
        }

        .logo i {
            font-size: 30px;
        }

        .nav-links {
            display: flex;
            gap: 20px;
        }

        .nav-links a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-links a:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #667eea;
            font-weight: 600;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .back-btn {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateX(-5px);
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .status-badge.actif {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.complet {
            background: #fff3cd;
            color: #856404;
        }

        .route-section {
            margin: 30px 0;
        }

        .route-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .route-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .route-icon.start {
            background: #d4edda;
            color: #28a745;
        }

        .route-icon.end {
            background: #f8d7da;
            color: #dc3545;
        }

        .route-text {
            flex: 1;
        }

        .route-location {
            font-weight: 700;
            color: #333;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .route-time {
            color: #666;
            font-size: 16px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin: 30px 0;
            padding: 20px 0;
            border-top: 2px solid #e0e0e0;
            border-bottom: 2px solid #e0e0e0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .detail-item i {
            color: #667eea;
            font-size: 20px;
            width: 30px;
        }

        .detail-label {
            font-size: 14px;
            color: #666;
        }

        .detail-value {
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }

        .description-section {
            margin: 20px 0;
        }

        .description-section h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .description-section p {
            color: #666;
            line-height: 1.6;
        }

        .conducteur-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .conducteur-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .conducteur-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 700;
        }

        .conducteur-info h3 {
            color: #333;
            margin-bottom: 5px;
        }

        .conducteur-info p {
            color: #666;
            font-size: 14px;
        }

        .booking-card {
            position: sticky;
            top: 100px;
        }

        .price-section {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .price-label {
            font-size: 14px;
            opacity: 0.9;
        }

        .price-value {
            font-size: 36px;
            font-weight: 700;
            margin: 10px 0;
        }

        .booking-form {
            margin: 20px 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .total-price {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 18px;
            font-weight: 700;
        }

        .btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .reservations-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #e0e0e0;
        }

        .reservations-section h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .reservation-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action {
            width: 35px;
            height: 35px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .btn-confirm {
            background: #28a745;
            color: white;
        }

        .btn-confirm:hover {
            background: #218838;
            transform: scale(1.1);
        }

        .btn-cancel {
            background: #dc3545;
            color: white;
        }

        .btn-cancel:hover {
            background: #c82333;
            transform: scale(1.1);
        }

        .status-badge.en_attente {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.confirmee {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.annulee {
            background: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .booking-card {
                position: static;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="../../accueil.php" class="logo">
                <i class="fas fa-car-side"></i>
                <span>Covoiturage</span>
            </a>
            
            <div class="nav-links">
                <a href="../../accueil.php"><i class="fas fa-home"></i> Accueil</a>
                <?php if ($currentUser): ?>
                    <a href="../trajets/proposer-trajet.php"><i class="fas fa-plus-circle"></i> Proposer un trajet</a>
                    <a href="../trajets/mes-trajets.php"><i class="fas fa-list"></i> Mes trajets</a>
                    <a href="../reservations/mes-reservations.php"><i class="fas fa-ticket-alt"></i> Mes réservations</a>
                <?php endif; ?>
            </div>

            <?php if ($currentUser): ?>
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <?php echo htmlspecialchars($currentUser['prenom']); ?>
                </div>
            <?php else: ?>
                <div class="nav-links">
                    <a href="../auth/login.php">Connexion</a>
                    <a href="../auth/register.html">Inscription</a>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container">
        <a href="../../accueil.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Retour aux trajets
        </a>

        <?php if ($success_message): ?>
            <div style="background: white; border-radius: 10px; padding: 15px 20px; margin-bottom: 20px; border-left: 4px solid #28a745; animation: slideDown 0.3s ease;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle" style="color: #28a745; font-size: 20px;"></i>
                    <span style="color: #155724; font-weight: 600;"><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div style="background: white; border-radius: 10px; padding: 15px 20px; margin-bottom: 20px; border-left: 4px solid #dc3545; animation: slideDown 0.3s ease;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-exclamation-circle" style="color: #dc3545; font-size: 20px;"></i>
                    <span style="color: #721c24; font-weight: 600;"><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Main Content -->
            <div>
                <div class="card">
                    <span class="status-badge <?php echo $trajet['statut']; ?>">
                        <?php echo ucfirst($trajet['statut']); ?>
                    </span>

                    <!-- Route -->
                    <div class="route-section">
                        <div class="route-item">
                            <div class="route-icon start">
                                <i class="fas fa-circle"></i>
                            </div>
                            <div class="route-text">
                                <div class="route-location"><?php echo htmlspecialchars($trajet['ville_depart']); ?></div>
                                <div class="route-time">
                                    Départ: <?php echo $date->format('d/m/Y à H:i'); ?>
                                </div>
                            </div>
                        </div>
                        <div class="route-item">
                            <div class="route-icon end">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="route-text">
                                <div class="route-location"><?php echo htmlspecialchars($trajet['ville_arrivee']); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="details-grid">
                        <div class="detail-item">
                            <i class="fas fa-users"></i>
                            <div>
                                <div class="detail-label">Places disponibles</div>
                                <div class="detail-value"><?php echo $trajet['places_disponibles']; ?> place(s)</div>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-euro-sign"></i>
                            <div>
                                <div class="detail-label">Prix par place</div>
                                <div class="detail-value"><?php echo number_format($trajet['prix_par_place'], 2); ?>€</div>
                            </div>
                        </div>
                        <?php if ($trajet['modele_vehicule']): ?>
                            <div class="detail-item">
                                <i class="fas fa-car"></i>
                                <div>
                                    <div class="detail-label">Véhicule</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($trajet['modele_vehicule']); ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="detail-item">
                            <i class="fas fa-clock"></i>
                            <div>
                                <div class="detail-label">Heure de départ</div>
                                <div class="detail-value"><?php echo $date->format('H:i'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if ($trajet['description']): ?>
                        <div class="description-section">
                            <h3><i class="fas fa-info-circle"></i> Description</h3>
                            <p><?php echo nl2br(htmlspecialchars($trajet['description'])); ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Conducteur Info -->
                    <div class="conducteur-card">
                        <div class="conducteur-header">
                            <div class="conducteur-avatar">
                                <?php echo strtoupper(substr($trajet['conducteur_prenom'], 0, 1)); ?>
                            </div>
                            <div class="conducteur-info">
                                <h3><?php echo htmlspecialchars($trajet['conducteur_prenom'] . ' ' . $trajet['conducteur_nom']); ?></h3>
                                <?php if ($total_avis > 0): ?>
                                    <p>
                                        <a href="../avis/voir-avis.php?user=<?php echo $trajet['conducteur_id']; ?>" 
                                           style="color: #ffc107; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                                            <i class="fas fa-star"></i> 
                                            <?php echo $note_moyenne; ?>/5 
                                            <span style="color: #666;">(<?php echo $total_avis; ?> avis)</span>
                                        </a>
                                    </p>
                                <?php else: ?>
                                    <p><i class="fas fa-star"></i> Conducteur vérifié</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($currentUser && !$is_owner): ?>
                            <a href="conversation.php?contact=<?php echo $trajet['conducteur_id']; ?>" 
                               style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease;">
                                <i class="fas fa-comment"></i> Contacter le conducteur
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Reservations (visible seulement pour le conducteur) -->
                    <?php if ($is_owner && !empty($reservations)): ?>
                        <div class="reservations-section">
                            <h3><i class="fas fa-users"></i> Réservations (<?php echo count($reservations); ?>)</h3>
                            <?php foreach ($reservations as $res): ?>
                                <div class="reservation-item">
                                    <div style="flex: 1;">
                                        <strong><?php echo htmlspecialchars($res['prenom'] . ' ' . $res['nom']); ?></strong>
                                        <span style="color: #666; margin-left: 10px;">
                                            <?php echo $res['nombre_places']; ?> place(s)
                                        </span>
                                        <br>
                                        <small style="color: #999;">
                                            Réservé le <?php echo date('d/m/Y', strtotime($res['date_reservation'])); ?>
                                        </small>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span class="status-badge <?php echo $res['statut']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $res['statut'])); ?>
                                        </span>
                                        <?php if ($res['statut'] === 'en_attente'): ?>
                                            <button onclick="confirmerReservation(<?php echo $res['id']; ?>)" 
                                                    class="btn-action btn-confirm" 
                                                    title="Confirmer la réservation">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button onclick="annulerReservationConducteur(<?php echo $res['id']; ?>)" 
                                                    class="btn-action btn-cancel" 
                                                    title="Refuser la réservation">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php elseif ($res['statut'] === 'confirmee'): ?>
                                            <button onclick="annulerReservationConducteur(<?php echo $res['id']; ?>)" 
                                                    class="btn-action btn-cancel" 
                                                    title="Annuler la réservation">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Booking Card -->
            <div>
                <div class="card booking-card">
                    <div class="price-section">
                        <div class="price-label">Prix par personne</div>
                        <div class="price-value"><?php echo number_format($trajet['prix_par_place'], 2); ?>€</div>
                        <div class="price-label"><?php echo $trajet['places_disponibles']; ?> place(s) disponible(s)</div>
                    </div>

                    <?php if ($is_owner): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            C'est votre propre trajet
                        </div>
                    <?php elseif ($user_has_reservation): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-check-circle"></i>
                            Vous avez déjà réservé ce trajet
                        </div>
                        <a href="../reservations/mes-reservations.php" class="btn btn-primary">
                            <i class="fas fa-ticket-alt"></i>
                            Voir mes réservations
                        </a>
                    <?php elseif ($is_past): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Ce trajet est déjà passé
                        </div>
                    <?php elseif ($trajet['statut'] !== 'actif' || $trajet['places_disponibles'] == 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Ce trajet n'est plus disponible
                        </div>
                    <?php else: ?>
                        <form action="../reservations/reserver-trajet.php" method="POST" id="bookingForm">
                            <input type="hidden" name="trajet_id" value="<?php echo $trajet['id']; ?>">
                            
                            <?php if (!$currentUser): ?>
                                <div class="alert alert-info" style="margin-bottom: 20px;">
                                    <i class="fas fa-info-circle"></i>
                                    <small>Remplissez vos coordonnées pour réserver</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="guest_nom">
                                        <i class="fas fa-user"></i>
                                        Nom complet <span style="color: red;">*</span>
                                    </label>
                                    <input type="text" name="guest_nom" id="guest_nom" 
                                           placeholder="Ex: Dupont Marie" required>
                                </div>

                                <div class="form-group">
                                    <label for="guest_email">
                                        <i class="fas fa-envelope"></i>
                                        Email <span style="color: red;">*</span>
                                    </label>
                                    <input type="email" name="guest_email" id="guest_email" 
                                           placeholder="exemple@email.com" required>
                                </div>

                                <div class="form-group">
                                    <label for="guest_tel">
                                        <i class="fas fa-phone"></i>
                                        Téléphone <span style="color: red;">*</span>
                                    </label>
                                    <input type="tel" name="guest_tel" id="guest_tel" 
                                           placeholder="06 12 34 56 78" required>
                                </div>

                                <div class="form-group">
                                    <label for="guest_password">
                                        <i class="fas fa-lock"></i>
                                        Créer un mot de passe <span style="color: red;">*</span>
                                    </label>
                                    <input type="password" name="guest_password" id="guest_password" 
                                           placeholder="Minimum 6 caractères" minlength="6" required>
                                    <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                                        <i class="fas fa-info-circle"></i> Pour vous reconnecter plus tard
                                    </small>
                                </div>
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label for="nombre_places">
                                    <i class="fas fa-users"></i>
                                    Nombre de places
                                </label>
                                <select name="nombre_places" id="nombre_places" required onchange="updateTotal()">
                                    <?php for ($i = 1; $i <= min(4, $trajet['places_disponibles']); $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?> place<?php echo $i > 1 ? 's' : ''; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <div class="total-price">
                                <span>Total</span>
                                <span id="totalPrice"><?php echo number_format($trajet['prix_par_place'], 2); ?>€</span>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check-circle"></i>
                                Réserver maintenant
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        const prixParPlace = <?php echo $trajet['prix_par_place']; ?>;

        function updateTotal() {
            const nombrePlaces = document.getElementById('nombre_places').value;
            const total = nombrePlaces * prixParPlace;
            document.getElementById('totalPrice').textContent = total.toFixed(2) + '€';
        }

        function confirmerReservation(reservationId) {
            if (confirm('Confirmer cette réservation ?')) {
                window.location.href = '../reservations/gerer-reservation.php?action=confirmer&id=' + reservationId + '&trajet=<?php echo $trajet_id; ?>';
            }
        }

        function annulerReservationConducteur(reservationId) {
            if (confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')) {
                window.location.href = '../reservations/gerer-reservation.php?action=annuler&id=' + reservationId + '&trajet=<?php echo $trajet_id; ?>';
            }
        }
    </script>
</body>
</html>
