<?php
/**
 * Page - Mes réservations
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier si l'utilisateur est connecté
requireLogin('../auth/login.php');

$currentUser = getCurrentUser();
$success = '';
$error = '';

// Gérer les messages
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'reservation_annulee') {
        $success = 'Votre réservation a été annulée avec succès.';
    } elseif ($_GET['success'] === 'avis_envoye') {
        $success = 'Votre avis a été publié avec succès. Merci pour votre contribution !';
    }
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'avis_deja_donne') {
        $error = 'Vous avez déjà donné un avis pour ce trajet.';
    } elseif ($_GET['error'] === 'trajet_non_termine') {
        $error = 'Vous ne pouvez donner un avis qu\'après la fin du trajet.';
    } elseif ($_GET['error'] === 'trajet_introuvable') {
        $error = 'Trajet introuvable.';
    } elseif ($_GET['error'] === 'non_autorise') {
        $error = 'Vous n\'êtes pas autorisé à donner un avis pour ce trajet.';
    }
}

// Récupérer les réservations de l'utilisateur
$reservations = [];
try {
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT 
            r.*,
            t.ville_depart,
            t.ville_arrivee,
            t.date_depart,
            t.prix_par_place,
            t.modele_vehicule,
            u.prenom as conducteur_prenom,
            u.nom as conducteur_nom,
            u.tel as conducteur_tel
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        JOIN utilisateurs u ON t.conducteur_id = u.id
        WHERE r.passager_id = ?
        ORDER BY t.date_depart DESC
    ");
    $stmt->execute([$currentUser['id']]);
    $reservations = $stmt->fetchAll();
    closeConnection($conn);
} catch (PDOException $e) {
    $error = 'Erreur lors de la récupération des réservations.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes réservations - Covoiturage</title>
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

        /* Menu Mobile */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: #667eea;
            cursor: pointer;
            padding: 5px;
        }

        .mobile-menu {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
        }

        .mobile-menu.active {
            display: block;
        }

        .mobile-menu-content {
            position: absolute;
            top: 0;
            right: 0;
            width: 280px;
            height: 100%;
            background: white;
            box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .mobile-menu.active .mobile-menu-content {
            transform: translateX(0);
        }

        .mobile-menu-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mobile-menu-close {
            background: none;
            border: none;
            font-size: 24px;
            color: #333;
            cursor: pointer;
        }

        .mobile-menu-items {
            padding: 20px 0;
        }

        .mobile-menu-items a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .mobile-menu-items a:hover {
            background: #f8f9fa;
        }

        .mobile-menu-items a i {
            width: 24px;
            color: #667eea;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            color: white;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 36px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideIn 0.3s ease-out;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card .icon {
            font-size: 30px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #333;
        }

        .stat-card .label {
            color: #666;
            font-size: 14px;
        }

        .reservations-grid {
            display: grid;
            gap: 20px;
        }

        .reservation-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .reservation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .reservation-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .route {
            flex: 1;
        }

        .route-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .route-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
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
            font-weight: 600;
            color: #333;
            font-size: 18px;
        }

        .route-time {
            font-size: 13px;
            color: #666;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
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

        .reservation-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            padding: 15px 0;
            border-top: 1px solid #e0e0e0;
            border-bottom: 1px solid #e0e0e0;
            margin: 15px 0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }

        .detail-item i {
            color: #667eea;
            width: 20px;
        }

        .conducteur-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .conducteur-info h4 {
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
        }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 60px 20px;
            text-align: center;
        }

        .empty-state i {
            font-size: 80px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #666;
            margin-bottom: 20px;
        }

        .total-price {
            background: #667eea;
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-size: 18px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .nav-links {
                display: none;
            }

            .reservation-details {
                grid-template-columns: 1fr;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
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
                <a href="../trajets/proposer-trajet.php"><i class="fas fa-plus-circle"></i> Proposer un trajet</a>
                <a href="../trajets/mes-trajets.php"><i class="fas fa-list"></i> Mes trajets</a>
                <a href="../reservations/mes-reservations.php"><i class="fas fa-ticket-alt"></i> Mes réservations</a>
                <a href="../messages/messages.php"><i class="fas fa-comments"></i> Messages</a>
                <a href="../avis/voir-avis.php?user=<?php echo $currentUser['id']; ?>"><i class="fas fa-star"></i> Mes avis</a>
            </div>

            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <?php echo htmlspecialchars($currentUser['prenom']); ?>
            </div>

            <!-- Bouton menu mobile -->
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Menu mobile -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-content">
            <div class="mobile-menu-header">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']); ?></span>
                </div>
                <button class="mobile-menu-close" id="mobileMenuClose">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mobile-menu-items">
                <a href="../../accueil.php"><i class="fas fa-home"></i> Accueil</a>
                <a href="../trajets/proposer-trajet.php"><i class="fas fa-plus-circle"></i> Proposer un trajet</a>
                <a href="../trajets/mes-trajets.php"><i class="fas fa-list"></i> Mes trajets</a>
                <a href="../reservations/mes-reservations.php"><i class="fas fa-ticket-alt"></i> Mes réservations</a>
                <a href="../messages/messages.php"><i class="fas fa-comments"></i> Messages</a>
                <a href="../avis/voir-avis.php?user=<?php echo $currentUser['id']; ?>"><i class="fas fa-star"></i> Mes avis</a>
                <?php if (isset($currentUser['role']) && $currentUser['role'] === 'admin'): ?>
                    <a href="../admin/admin.php" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white; margin: 5px 0; border-radius: 8px;">
                        <i class="fas fa-shield-alt"></i> Administration
                    </a>
                <?php endif; ?>
                <a href="../auth/logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-ticket-alt"></i> Mes réservations</h1>
            <p>Consultez vos réservations de covoiturage</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon"><i class="fas fa-ticket-alt"></i></div>
                <div class="number"><?php echo count($reservations); ?></div>
                <div class="label">Réservations totales</div>
            </div>
            <div class="stat-card">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <div class="number"><?php echo count(array_filter($reservations, fn($r) => $r['statut'] === 'confirmee')); ?></div>
                <div class="label">Confirmées</div>
            </div>
            <div class="stat-card">
                <div class="icon"><i class="fas fa-euro-sign"></i></div>
                <div class="number"><?php echo number_format(array_sum(array_map(fn($r) => $r['prix_par_place'] * $r['nombre_places'], $reservations)), 2); ?>€</div>
                <div class="label">Total dépensé</div>
            </div>
        </div>

        <!-- Liste des réservations -->
        <div class="reservations-grid">
            <?php if (empty($reservations)): ?>
                <div class="empty-state">
                    <i class="fas fa-ticket-alt"></i>
                    <h3>Aucune réservation</h3>
                    <p>Vous n'avez pas encore réservé de trajet.</p>
                    <a href="../../accueil.php" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Trouver un trajet
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($reservations as $reservation): 
                    $date = new DateTime($reservation['date_depart']);
                    $total_prix = $reservation['prix_par_place'] * $reservation['nombre_places'];
                    $is_past = $date < new DateTime();
                ?>
                    <div class="reservation-card">
                        <div class="reservation-header">
                            <div class="route">
                                <div class="route-item">
                                    <div class="route-icon start">
                                        <i class="fas fa-circle"></i>
                                    </div>
                                    <div class="route-text">
                                        <div class="route-location"><?php echo htmlspecialchars($reservation['ville_depart']); ?></div>
                                        <div class="route-time">
                                            <?php echo $date->format('d/m/Y à H:i'); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="route-item">
                                    <div class="route-icon end">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="route-text">
                                        <div class="route-location"><?php echo htmlspecialchars($reservation['ville_arrivee']); ?></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge <?php echo $reservation['statut']; ?>">
                                    <?php 
                                    $statuts = [
                                        'en_attente' => 'En attente',
                                        'confirmee' => 'Confirmée',
                                        'annulee' => 'Annulée'
                                    ];
                                    echo $statuts[$reservation['statut']] ?? ucfirst($reservation['statut']);
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="reservation-details">
                            <div class="detail-item">
                                <i class="fas fa-users"></i>
                                <span><?php echo $reservation['nombre_places']; ?> place(s) réservée(s)</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-euro-sign"></i>
                                <span><?php echo number_format($reservation['prix_par_place'], 2); ?>€ / place</span>
                            </div>
                            <?php if ($reservation['modele_vehicule']): ?>
                                <div class="detail-item">
                                    <i class="fas fa-car"></i>
                                    <span><?php echo htmlspecialchars($reservation['modele_vehicule']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="conducteur-info">
                            <h4><i class="fas fa-user-circle"></i> Conducteur</h4>
                            <div class="detail-item">
                                <i class="fas fa-user"></i>
                                <span><?php echo htmlspecialchars($reservation['conducteur_prenom'] . ' ' . $reservation['conducteur_nom']); ?></span>
                            </div>
                            <?php if ($reservation['statut'] === 'confirmee'): ?>
                                <div class="detail-item">
                                    <i class="fas fa-phone"></i>
                                    <span><?php echo htmlspecialchars($reservation['conducteur_tel']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="total-price">
                            Total: <?php echo number_format($total_prix, 2); ?>€
                        </div>

                        <?php if ($reservation['statut'] !== 'annulee' && !$is_past): ?>
                            <div class="actions">
                                <button onclick="annulerReservation(<?php echo $reservation['id']; ?>)" class="btn btn-danger">
                                    <i class="fas fa-times-circle"></i>
                                    Annuler la réservation
                                </button>
                            </div>
                        <?php endif; ?>
                        
                        <?php 
                        // Afficher le bouton "Laisser un avis" si le trajet est terminé et confirmé
                        if ($is_past && $reservation['statut'] === 'confirmee'): 
                            // Vérifier si un avis a déjà été donné
                            try {
                                $conn_temp = getConnection();
                                $stmt_avis = $conn_temp->prepare("
                                    SELECT id FROM avis 
                                    WHERE trajet_id = ? AND evaluateur_id = ? AND evalue_id = 
                                        (SELECT conducteur_id FROM trajets WHERE id = ?)
                                ");
                                $stmt_avis->execute([
                                    $reservation['trajet_id'], 
                                    $currentUser['id'],
                                    $reservation['trajet_id']
                                ]);
                                $avis_donne = $stmt_avis->fetch();
                                closeConnection($conn_temp);
                                
                                // Récupérer l'ID du conducteur
                                $conn_temp2 = getConnection();
                                $stmt_conducteur = $conn_temp2->prepare("SELECT conducteur_id FROM trajets WHERE id = ?");
                                $stmt_conducteur->execute([$reservation['trajet_id']]);
                                $conducteur = $stmt_conducteur->fetch();
                                closeConnection($conn_temp2);
                            } catch (PDOException $e) {
                                $avis_donne = false;
                                $conducteur = null;
                            }
                        ?>
                            <div class="actions" style="margin-top: 15px;">
                                <?php if (!$avis_donne && $conducteur): ?>
                                    <a href="laisser-avis.php?trajet=<?php echo $reservation['trajet_id']; ?>&user=<?php echo $conducteur['conducteur_id']; ?>" 
                                       class="btn btn-primary" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);">
                                        <i class="fas fa-star"></i>
                                        Laisser un avis
                                    </a>
                                <?php else: ?>
                                    <div style="color: #28a745; padding: 10px; background: #d4edda; border-radius: 10px; text-align: center;">
                                        <i class="fas fa-check-circle"></i> Avis déjà donné
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function annulerReservation(reservationId) {
            if (confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')) {
                window.location.href = `annuler-reservation.php?id=${reservationId}`;
            }
        }

        // Menu mobile
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuClose = document.getElementById('mobileMenuClose');

        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.add('active');
            document.body.style.overflow = 'hidden';
        });

        mobileMenuClose.addEventListener('click', function() {
            mobileMenu.classList.remove('active');
            document.body.style.overflow = '';
        });

        mobileMenu.addEventListener('click', function(e) {
            if (e.target === mobileMenu) {
                mobileMenu.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        document.querySelectorAll('.mobile-menu-items a').forEach(link => {
            link.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
    </script>
</body>
</html>
