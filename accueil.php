<?php
/**
 * Page d'accueil - Accessible à tous mais avec fonctionnalités selon connexion
 */
require_once __DIR__ . '/auth.php';

// Vérifier si l'utilisateur est connecté
$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;


// Récupérer les filtres de recherche
$ville_depart = isset($_GET['depart']) ? trim($_GET['depart']) : '';
$ville_arrivee = isset($_GET['arrivee']) ? trim($_GET['arrivee']) : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';

// Message de succès pour les invités
$success_message = '';
if (isset($_GET['success']) && $_GET['success'] === 'reservation_reussie_guest') {
    $success_message = 'Réservation confirmée ! Votre compte a été créé, vous pouvez maintenant vous connecter avec votre email et mot de passe. Le conducteur vous contactera bientôt.';
}

// Construire la requête SQL
$sql = "
    SELECT 
        t.*,
        u.prenom as conducteur_prenom,
        u.nom as conducteur_nom
    FROM trajets t
    JOIN utilisateurs u ON t.conducteur_id = u.id
    WHERE t.statut IN ('actif', 'complet')
    AND DATE(t.date_depart) >= CURDATE()
";

$params = [];

if ($ville_depart) {
    $sql .= " AND t.ville_depart LIKE ?";
    $params[] = "%$ville_depart%";
}

if ($ville_arrivee) {
    $sql .= " AND t.ville_arrivee LIKE ?";
    $params[] = "%$ville_arrivee%";
}

// Filtres de date
switch ($date_filter) {
    case 'today':
        $sql .= " AND DATE(t.date_depart) = CURDATE()";
        break;
    case 'tomorrow':
        $sql .= " AND DATE(t.date_depart) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
        break;
    case 'week':
        $sql .= " AND t.date_depart BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)";
        break;
}

$sql .= " ORDER BY t.date_depart ASC LIMIT 50";

// Récupérer les trajets
$trajets = [];
try {
    $conn = getConnection();
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $trajets = $stmt->fetchAll();
    closeConnection($conn);
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des trajets.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Covoiturage - Accueil</title>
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

        /* Header/Navigation */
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
            gap: 30px;
            align-items: center;
        }

        .nav-links a {
            color: #333;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 8px 15px;
            border-radius: 8px;
        }

        .nav-links a:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 15px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 25px;
            color: #667eea;
            font-weight: 600;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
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

        .btn {
            padding: 10px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 14px;
            display: inline-block;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-logout {
            background: #dc3545;
            color: white;
        }

        .btn-logout:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 20px;
            text-align: center;
            color: white;
        }

        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .hero p {
            font-size: 20px;
            margin-bottom: 40px;
            opacity: 0.95;
        }

        /* Search Section */
        .search-section {
            max-width: 900px;
            margin: -40px auto 40px;
            padding: 0 20px;
        }

        .search-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        }

        .search-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .input-with-icon {
            position: relative;
        }

        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
        }

        .form-group input {
            padding: 12px 12px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-search {
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        /* Content Section */
        .content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-header h2 {
            font-size: 32px;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .filter-btn {
            padding: 8px 20px;
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: white;
            color: #667eea;
            text-decoration: none;
        }

        /* Offer Cards */
        .offers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .offer-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .offer-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .driver-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .driver-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 20px;
        }

        .driver-details h3 {
            font-size: 16px;
            color: #333;
            margin-bottom: 3px;
        }

        .driver-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            color: #666;
        }

        .driver-rating i {
            color: #ffc107;
        }

        .price {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }

        .price span {
            font-size: 14px;
            color: #999;
        }

        .route {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .route-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .route-item:last-child {
            margin-bottom: 0;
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
            margin-bottom: 2px;
        }

        .route-time {
            font-size: 13px;
            color: #666;
        }

        .offer-details {
            display: flex;
            justify-content: space-between;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
        }

        .detail-item i {
            color: #667eea;
        }

        /* Footer */
        .footer {
            background: rgba(0, 0, 0, 0.2);
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-top: 60px;
        }

        .footer p {
            margin-bottom: 10px;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 15px;
        }

        .footer-links a {
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.8);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .nav-container {
                padding: 0 15px;
            }

            .nav-links {
                gap: 15px;
            }

            .nav-links a {
                padding: 6px 12px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .nav-links {
                display: none;
            }

            .logo span {
                display: none;
            }

            .nav-buttons {
                gap: 10px;
            }

            .btn {
                padding: 8px 15px;
                font-size: 13px;
            }

            .user-info span {
                display: none;
            }

            .hero {
                padding: 40px 20px;
            }

            .hero h1 {
                font-size: 28px;
                margin-bottom: 15px;
            }

            .hero p {
                font-size: 16px;
                margin-bottom: 25px;
            }

            .hero .btn-primary {
                font-size: 16px !important;
                padding: 12px 30px !important;
            }

            .search-section {
                margin: -30px auto 30px;
            }

            .search-card {
                padding: 20px;
            }

            .search-form {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .btn-search {
                width: 100%;
                justify-content: center;
            }

            .content {
                padding: 30px 15px;
            }

            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .section-header h2 {
                font-size: 24px;
            }

            .filter-buttons {
                overflow-x: auto;
                width: 100%;
                padding-bottom: 5px;
            }

            .filter-buttons::-webkit-scrollbar {
                height: 4px;
            }

            .filter-buttons::-webkit-scrollbar-thumb {
                background: rgba(255, 255, 255, 0.5);
                border-radius: 4px;
            }

            .offers-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .offer-card {
                padding: 20px;
            }

            .price {
                font-size: 20px;
            }

            .footer {
                padding: 25px 15px;
                margin-top: 40px;
            }

            .footer-links {
                flex-direction: column;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            .logo {
                font-size: 20px;
            }

            .logo i {
                font-size: 24px;
            }

            .hero h1 {
                font-size: 24px;
            }

            .hero p {
                font-size: 14px;
            }

            .search-card {
                padding: 15px;
            }

            .form-group label {
                font-size: 13px;
            }

            .form-group input {
                padding: 10px 10px 10px 40px;
                font-size: 14px;
            }

            .section-header h2 {
                font-size: 20px;
            }

            .filter-btn {
                padding: 6px 15px;
                font-size: 13px;
                white-space: nowrap;
            }

            .offer-card {
                padding: 15px;
            }

            .driver-avatar {
                width: 40px;
                height: 40px;
                font-size: 16px;
            }

            .driver-details h3 {
                font-size: 14px;
            }

            .price {
                font-size: 18px;
            }

            .route {
                padding: 12px;
            }

            .offer-details {
                flex-wrap: wrap;
                gap: 10px;
            }

            .detail-item {
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="accueil.php" class="logo">
                <i class="fas fa-car-side"></i>
                <span>Covoiturage</span>
            </a>
            
            <div class="nav-links">
                <a href="accueil.php"><i class="fas fa-home"></i> Accueil</a>
                <a href="#"><i class="fas fa-search"></i> Rechercher</a>
                <?php if ($isLoggedIn): ?>
                    <a href="pages/trajets/proposer-trajet.php"><i class="fas fa-plus-circle"></i> Proposer un trajet</a>
                    <a href="pages/messages/messages.php"><i class="fas fa-comments"></i> Messages</a>
                    <?php if (isset($currentUser['role']) && $currentUser['role'] === 'admin'): ?>
                        <a href="pages/admin/admin.php" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white;">
                            <i class="fas fa-shield-alt"></i> Administration
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                <!-- <a href="#"><i class="fas fa-info-circle"></i> À propos</a> -->
            </div>

            <div class="nav-buttons">
                <?php if ($isLoggedIn): ?>
                    <div class="user-menu">
                        <div class="user-info">
                            <div class="user-avatar">
                                <?php 
                                    $initials = strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1));
                                    echo htmlspecialchars($initials);
                                ?>
                            </div>
                            <span><?php echo htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']); ?></span>
                        </div>
                        <a href="pages/auth/logout.php" class="btn btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    </div>
                <?php else: ?>
                    <a href="pages/auth/login.php" class="btn btn-outline">Connexion</a>
                    <a href="pages/auth/register.html" class="btn btn-primary">Inscription</a>
                <?php endif; ?>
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
                <?php if ($isLoggedIn): ?>
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php 
                                $initials = strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1));
                                echo htmlspecialchars($initials);
                            ?>
                        </div>
                        <span><?php echo htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']); ?></span>
                    </div>
                <?php else: ?>
                    <span style="font-weight: 600; color: #667eea;">Menu</span>
                <?php endif; ?>
                <button class="mobile-menu-close" id="mobileMenuClose">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mobile-menu-items">
                <a href="accueil.php"><i class="fas fa-home"></i> Accueil</a>
                <a href="#"><i class="fas fa-search"></i> Rechercher</a>
                <?php if ($isLoggedIn): ?>
                    <a href="pages/trajets/proposer-trajet.php"><i class="fas fa-plus-circle"></i> Proposer un trajet</a>
                    <a href="pages/trajets/mes-trajets.php"><i class="fas fa-route"></i> Mes Trajets</a>
                    <a href="pages/reservations/mes-reservations.php"><i class="fas fa-ticket-alt"></i> Mes Réservations</a>
                    <a href="pages/messages/messages.php"><i class="fas fa-comments"></i> Messages</a>
                    <?php if (isset($currentUser['role']) && $currentUser['role'] === 'admin'): ?>
                        <a href="pages/admin/admin.php" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%); color: white; margin: 5px 0; border-radius: 8px;">
                            <i class="fas fa-shield-alt"></i> Administration
                        </a>
                    <?php endif; ?>
                    <a href="pages/auth/logout.php" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                <?php else: ?>
                    <a href="pages/auth/login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a>
                    <a href="pages/auth/register.html"><i class="fas fa-user-plus"></i> Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="hero">
        <h1>Voyagez ensemble, économisez ensemble</h1>
        <p>Trouvez des covoiturages partout en France</p>
        <?php if ($isLoggedIn): ?>
            <a href="pages/trajets/proposer-trajet.php" class="btn btn-primary" style="font-size: 18px; padding: 15px 40px;">
                <i class="fas fa-plus-circle"></i> Proposer un trajet
            </a>
        <?php endif; ?>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <?php if ($success_message): ?>
            <div style="background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); animation: slideDown 0.5s ease;">
                <div style="display: flex; align-items: center; gap: 15px; color: #28a745;">
                    <i class="fas fa-check-circle" style="font-size: 30px;"></i>
                    <div>
                        <h3 style="margin-bottom: 5px; color: #28a745;">Réservation confirmée !</h3>
                        <p style="margin: 0; color: #666;"><?php echo htmlspecialchars($success_message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="search-card">
            <form class="search-form" method="GET" action="accueil.php">
                <div class="form-group">
                    <label for="depart">Départ</label>
                    <div class="input-with-icon">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" name="depart" id="depart" placeholder="Ville de départ" value="<?php echo htmlspecialchars($ville_depart); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="arrivee">Arrivée</label>
                    <div class="input-with-icon">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" name="arrivee" id="arrivee" placeholder="Ville d'arrivée" value="<?php echo htmlspecialchars($ville_arrivee); ?>">
                    </div>
                </div>
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i>
                    Rechercher
                </button>
            </form>
        </div>
    </section>

    <!-- Content Section -->
    <section class="content">
        <div class="section-header">
            <h2><i class="fas fa-fire"></i> Trajets Disponibles</h2>
            <div class="filter-buttons">
                <a href="accueil.php?date_filter=all&depart=<?php echo urlencode($ville_depart); ?>&arrivee=<?php echo urlencode($ville_arrivee); ?>" 
                   class="filter-btn <?php echo $date_filter === 'all' ? 'active' : ''; ?>">Tous</a>
                <a href="accueil.php?date_filter=today&depart=<?php echo urlencode($ville_depart); ?>&arrivee=<?php echo urlencode($ville_arrivee); ?>" 
                   class="filter-btn <?php echo $date_filter === 'today' ? 'active' : ''; ?>">Aujourd'hui</a>
                <a href="accueil.php?date_filter=tomorrow&depart=<?php echo urlencode($ville_depart); ?>&arrivee=<?php echo urlencode($ville_arrivee); ?>" 
                   class="filter-btn <?php echo $date_filter === 'tomorrow' ? 'active' : ''; ?>">Demain</a>
                <a href="accueil.php?date_filter=week&depart=<?php echo urlencode($ville_depart); ?>&arrivee=<?php echo urlencode($ville_arrivee); ?>" 
                   class="filter-btn <?php echo $date_filter === 'week' ? 'active' : ''; ?>">Cette semaine</a>
            </div>
        </div>

        <div class="offers-grid" id="offersContainer">
            <?php if (empty($trajets)): ?>
                <div style="background: white; padding: 60px; border-radius: 15px; text-align: center; grid-column: 1/-1;">
                    <i class="fas fa-search" style="font-size: 60px; color: #e0e0e0; margin-bottom: 20px;"></i>
                    <h3 style="color: #333; margin-bottom: 10px;">Aucun trajet trouvé</h3>
                    <p style="color: #666;">Essayez avec d'autres critères de recherche ou consultez tous les trajets disponibles.</p>
                </div>
            <?php else: ?>
                <?php foreach ($trajets as $trajet): 
                    $date = new DateTime($trajet['date_depart']);
                    $initiales = strtoupper(substr($trajet['conducteur_prenom'], 0, 1) . substr($trajet['conducteur_nom'], 0, 1));
                ?>
                    <div class="offer-card" onclick="window.location.href='pages/trajets/trajet-details.php?id=<?php echo $trajet['id']; ?>'">
                        <div class="offer-header">
                            <div class="driver-info">
                                <div class="driver-avatar"><?php echo htmlspecialchars($initiales); ?></div>
                                <div class="driver-details">
                                    <h3><?php echo htmlspecialchars($trajet['conducteur_prenom'] . ' ' . $trajet['conducteur_nom']); ?></h3>
                                    <div class="driver-rating">
                                        <i class="fas fa-star"></i>
                                        <span>Conducteur vérifié</span>
                                    </div>
                                </div>
                            </div>
                            <div class="price"><?php echo number_format($trajet['prix_par_place'], 0); ?>€<span>/pers</span></div>
                        </div>
                        <div class="route">
                            <div class="route-item">
                                <div class="route-icon start"><i class="fas fa-circle"></i></div>
                                <div class="route-text">
                                    <div class="route-location"><?php echo htmlspecialchars($trajet['ville_depart']); ?></div>
                                    <div class="route-time"><?php echo $date->format('d/m/Y à H:i'); ?></div>
                                </div>
                            </div>
                            <div class="route-item">
                                <div class="route-icon end"><i class="fas fa-map-marker-alt"></i></div>
                                <div class="route-text">
                                    <div class="route-location"><?php echo htmlspecialchars($trajet['ville_arrivee']); ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="offer-details">
                            <div class="detail-item">
                                <i class="fas fa-users"></i>
                                <span><?php echo $trajet['places_disponibles']; ?> place(s)</span>
                            </div>
                            <?php if ($trajet['modele_vehicule']): ?>
                                <div class="detail-item">
                                    <i class="fas fa-car"></i>
                                    <span><?php echo htmlspecialchars($trajet['modele_vehicule']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="detail-item">
                                <i class="fas fa-<?php echo $trajet['statut'] === 'complet' ? 'times-circle' : 'check-circle'; ?>"></i>
                                <span><?php echo $trajet['statut'] === 'complet' ? 'Complet' : 'Disponible'; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Covoiturage. Tous droits réservés.</p>
        <div class="footer-links">
            <a href="#">Mentions légales</a>
            <a href="#">Conditions d'utilisation</a>
            <a href="#">Politique de confidentialité</a>
            <a href="#">Contact</a>
        </div>
    </footer>

    <script>
        // Filter buttons styling
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.style.textDecoration = 'none';
        });

        // Menu mobile
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuClose = document.getElementById('mobileMenuClose');

        // Ouvrir le menu
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.add('active');
            document.body.style.overflow = 'hidden'; // Empêcher le scroll du body
        });

        // Fermer le menu avec le bouton X
        mobileMenuClose.addEventListener('click', function() {
            mobileMenu.classList.remove('active');
            document.body.style.overflow = ''; // Rétablir le scroll
        });

        // Fermer le menu en cliquant sur le fond sombre
        mobileMenu.addEventListener('click', function(e) {
            if (e.target === mobileMenu) {
                mobileMenu.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Fermer le menu lors du clic sur un lien
        document.querySelectorAll('.mobile-menu-items a').forEach(link => {
            link.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
    </script>
</body>
</html>
