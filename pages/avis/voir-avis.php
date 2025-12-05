<?php
/**
 * Page pour voir tous les avis d'un utilisateur
 */
require_once __DIR__ . '/../../auth.php';

$user_id = isset($_GET['user']) ? (int)$_GET['user'] : 0;

if ($user_id <= 0) {
    header('Location: accueil.php');
    exit();
}

try {
    $conn = getConnection();
    
    // Récupérer les infos de l'utilisateur
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        closeConnection($conn);
        header('Location: accueil.php');
        exit();
    }
    
    // Récupérer tous les avis reçus
    $stmt = $conn->prepare("
        SELECT a.*, 
               u.prenom as evaluateur_prenom, 
               u.nom as evaluateur_nom,
               t.ville_depart,
               t.ville_arrivee,
               t.date_depart
        FROM avis a
        JOIN utilisateurs u ON a.evaluateur_id = u.id
        JOIN trajets t ON a.trajet_id = t.id
        WHERE a.evalue_id = ?
        ORDER BY a.date_creation DESC
    ");
    $stmt->execute([$user_id]);
    $avis = $stmt->fetchAll();
    
    // Calculer la note moyenne
    $stmt = $conn->prepare("
        SELECT AVG(note) as moyenne, COUNT(*) as total
        FROM avis 
        WHERE evalue_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    $note_moyenne = $stats['moyenne'] ? round($stats['moyenne'], 1) : 0;
    $total_avis = $stats['total'];
    
    // Répartition des notes
    $stmt = $conn->prepare("
        SELECT note, COUNT(*) as count
        FROM avis 
        WHERE evalue_id = ?
        GROUP BY note
        ORDER BY note DESC
    ");
    $stmt->execute([$user_id]);
    $repartition = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    die('Erreur lors de la récupération des avis.');
}

$isLoggedIn = isLoggedIn();
$currentUser = $isLoggedIn ? getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis de <?php echo htmlspecialchars($user['prenom']); ?> - Covoiturage</title>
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
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .profile-header {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 30px;
            text-align: center;
        }

        .avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: 700;
            margin: 0 auto 20px;
        }

        .profile-header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .rating-summary {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }

        .rating-score {
            font-size: 48px;
            font-weight: 700;
            color: #667eea;
        }

        .rating-details {
            text-align: left;
        }

        .stars-display {
            color: #ffc107;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .rating-count {
            color: #666;
            font-size: 14px;
        }

        .rating-bars {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .rating-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .rating-bar:last-child {
            margin-bottom: 0;
        }

        .bar-label {
            font-size: 14px;
            color: #666;
            width: 60px;
        }

        .bar-container {
            flex: 1;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.5s ease;
        }

        .bar-count {
            font-size: 14px;
            color: #666;
            width: 40px;
            text-align: right;
        }

        .section-title {
            color: white;
            font-size: 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .avis-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .avis-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .avis-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .reviewer-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }

        .reviewer-details h3 {
            color: #333;
            font-size: 16px;
            margin-bottom: 3px;
        }

        .reviewer-date {
            color: #999;
            font-size: 13px;
        }

        .avis-rating {
            display: flex;
            gap: 3px;
            color: #ffc107;
            font-size: 18px;
        }

        .trajet-info {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #666;
        }

        .trajet-info i {
            color: #667eea;
            margin-right: 5px;
        }

        .avis-comment {
            color: #333;
            line-height: 1.6;
            font-size: 15px;
        }

        .no-avis {
            background: white;
            padding: 60px;
            border-radius: 15px;
            text-align: center;
        }

        .no-avis i {
            font-size: 60px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }

        .no-avis h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .no-avis p {
            color: #666;
        }

        @media (max-width: 768px) {
            .profile-header {
                padding: 25px;
            }

            .rating-summary {
                flex-direction: column;
            }

            .rating-details {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="../../accueil.php" class="logo">
                <i class="fas fa-car-side"></i>
                <span>Covoiturage</span>
            </a>
            <a href="../../accueil.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="profile-header">
            <div class="avatar-large">
                <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
            </div>
            <h1><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h1>
            
            <?php if ($total_avis > 0): ?>
                <div class="rating-summary">
                    <div class="rating-score"><?php echo $note_moyenne; ?></div>
                    <div class="rating-details">
                        <div class="stars-display">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= floor($note_moyenne)) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($i - $note_moyenne < 1) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                        <div class="rating-count">
                            <?php echo $total_avis; ?> avis
                        </div>
                    </div>
                </div>

                <div class="rating-bars">
                    <?php
                    for ($i = 5; $i >= 1; $i--) {
                        $count = isset($repartition[$i]) ? $repartition[$i] : 0;
                        $percentage = $total_avis > 0 ? ($count / $total_avis) * 100 : 0;
                    ?>
                        <div class="rating-bar">
                            <div class="bar-label">
                                <?php echo $i; ?> <i class="fas fa-star" style="color: #ffc107; font-size: 12px;"></i>
                            </div>
                            <div class="bar-container">
                                <div class="bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <div class="bar-count"><?php echo $count; ?></div>
                        </div>
                    <?php } ?>
                </div>
            <?php else: ?>
                <p style="color: #999; margin-top: 10px;">Aucun avis pour le moment</p>
            <?php endif; ?>
        </div>

        <?php if (!empty($avis)): ?>
            <h2 class="section-title">
                <i class="fas fa-comments"></i>
                Tous les avis (<?php echo count($avis); ?>)
            </h2>

            <div class="avis-list">
                <?php foreach ($avis as $a): 
                    $date = new DateTime($a['date_creation']);
                    $initiales = strtoupper(substr($a['evaluateur_prenom'], 0, 1) . substr($a['evaluateur_nom'], 0, 1));
                ?>
                    <div class="avis-card">
                        <div class="avis-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar"><?php echo $initiales; ?></div>
                                <div class="reviewer-details">
                                    <h3><?php echo htmlspecialchars($a['evaluateur_prenom'] . ' ' . $a['evaluateur_nom']); ?></h3>
                                    <div class="reviewer-date">
                                        <?php 
                                        $now = new DateTime();
                                        $diff = $now->diff($date);
                                        if ($diff->days == 0) {
                                            echo "Aujourd'hui";
                                        } elseif ($diff->days == 1) {
                                            echo "Hier";
                                        } elseif ($diff->days < 7) {
                                            echo "Il y a " . $diff->days . " jours";
                                        } else {
                                            echo $date->format('d/m/Y');
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="avis-rating">
                                <?php for ($i = 0; $i < 5; $i++): ?>
                                    <i class="<?php echo $i < $a['note'] ? 'fas' : 'far'; ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="trajet-info">
                            <i class="fas fa-route"></i>
                            <?php 
                            echo htmlspecialchars($a['ville_depart']) . ' → ' . htmlspecialchars($a['ville_arrivee']);
                            echo ' • ' . (new DateTime($a['date_depart']))->format('d/m/Y');
                            ?>
                        </div>

                        <?php if ($a['commentaire']): ?>
                            <div class="avis-comment">
                                <?php echo nl2br(htmlspecialchars($a['commentaire'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
