<?php
/**
 * Page de messagerie - Conversations
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

$currentUser = getCurrentUser();

try {
    $conn = getConnection();
    
    // Récupérer toutes les conversations (groupées par utilisateur)
    $stmt = $conn->prepare("
        SELECT DISTINCT
            CASE 
                WHEN m.expediteur_id = ? THEN m.destinataire_id 
                ELSE m.expediteur_id 
            END as contact_id,
            u.prenom,
            u.nom,
            (SELECT message FROM messages 
             WHERE (expediteur_id = ? AND destinataire_id = contact_id) 
                OR (expediteur_id = contact_id AND destinataire_id = ?)
             ORDER BY date_envoi DESC LIMIT 1) as dernier_message,
            (SELECT date_envoi FROM messages 
             WHERE (expediteur_id = ? AND destinataire_id = contact_id) 
                OR (expediteur_id = contact_id AND destinataire_id = ?)
             ORDER BY date_envoi DESC LIMIT 1) as derniere_date,
            (SELECT COUNT(*) FROM messages 
             WHERE expediteur_id = contact_id 
                AND destinataire_id = ? 
                AND lu = 0) as non_lus
        FROM messages m
        JOIN utilisateurs u ON u.id = CASE 
            WHEN m.expediteur_id = ? THEN m.destinataire_id 
            ELSE m.expediteur_id 
        END
        WHERE m.expediteur_id = ? OR m.destinataire_id = ?
        ORDER BY derniere_date DESC
    ");
    
    $stmt->execute([
        $currentUser['id'], $currentUser['id'], $currentUser['id'],
        $currentUser['id'], $currentUser['id'], $currentUser['id'],
        $currentUser['id'], $currentUser['id'], $currentUser['id']
    ]);
    $conversations = $stmt->fetchAll();
    
    // Compter les messages non lus
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_non_lus 
        FROM messages 
        WHERE destinataire_id = ? AND lu = 0
    ");
    $stmt->execute([$currentUser['id']]);
    $total_non_lus = $stmt->fetch()['total_non_lus'];
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    $conversations = [];
    $total_non_lus = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie - Covoiturage</title>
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
            position: relative;
        }

        .nav-links a:hover {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .badge {
            position: absolute;
            top: 0;
            right: 0;
            background: #dc3545;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 700;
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
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .page-header h1 {
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header h1 i {
            color: #667eea;
        }

        .conversations-list {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .conversation-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .conversation-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }

        .conversation-item.unread {
            background: #e7f3ff;
            border-left: 4px solid #667eea;
        }

        .avatar {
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
            margin-right: 15px;
        }

        .conversation-info {
            flex: 1;
        }

        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }

        .contact-name {
            font-weight: 700;
            color: #333;
            font-size: 16px;
        }

        .conversation-date {
            color: #999;
            font-size: 13px;
        }

        .last-message {
            color: #666;
            font-size: 14px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .unread-badge {
            background: #667eea;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 700;
            margin-left: 10px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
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

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .nav-links {
                display: none;
            }

            .avatar {
                width: 50px;
                height: 50px;
                font-size: 20px;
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
                <a href="../messages/messages.php" style="background: rgba(102, 126, 234, 0.1); color: #667eea;">
                    <i class="fas fa-comments"></i> Messages
                    <?php if ($total_non_lus > 0): ?>
                        <span class="badge"><?php echo $total_non_lus; ?></span>
                    <?php endif; ?>
                </a>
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
                <a href="../messages/messages.php"><i class="fas fa-comments"></i> Messages
                    <?php if ($total_non_lus > 0): ?>
                        <span class="badge"><?php echo $total_non_lus; ?></span>
                    <?php endif; ?>
                </a>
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
            <h1>
                <i class="fas fa-comments"></i>
                Messagerie
                <?php if ($total_non_lus > 0): ?>
                    <span style="background: #dc3545; color: white; padding: 5px 12px; border-radius: 15px; font-size: 14px;">
                        <?php echo $total_non_lus; ?> nouveau<?php echo $total_non_lus > 1 ? 'x' : ''; ?>
                    </span>
                <?php endif; ?>
            </h1>
            <p style="color: #666; margin-top: 10px;">Vos conversations avec les conducteurs et passagers</p>
        </div>

        <div class="conversations-list">
            <?php if (empty($conversations)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucune conversation</h3>
                    <p>Commencez à échanger avec les conducteurs et passagers</p>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $conv): 
                    $initiales = strtoupper(substr($conv['prenom'], 0, 1) . substr($conv['nom'], 0, 1));
                    $date = new DateTime($conv['derniere_date']);
                    $now = new DateTime();
                    $diff = $now->diff($date);
                    
                    if ($diff->days == 0) {
                        $dateStr = $date->format('H:i');
                    } elseif ($diff->days == 1) {
                        $dateStr = 'Hier';
                    } else {
                        $dateStr = $date->format('d/m/Y');
                    }
                ?>
                    <a href="conversation.php?contact=<?php echo $conv['contact_id']; ?>" 
                       class="conversation-item <?php echo $conv['non_lus'] > 0 ? 'unread' : ''; ?>">
                        <div class="avatar"><?php echo $initiales; ?></div>
                        <div class="conversation-info">
                            <div class="conversation-header">
                                <span class="contact-name">
                                    <?php echo htmlspecialchars($conv['prenom'] . ' ' . $conv['nom']); ?>
                                </span>
                                <span class="conversation-date"><?php echo $dateStr; ?></span>
                            </div>
                            <div class="last-message">
                                <?php if ($conv['non_lus'] > 0): ?>
                                    <strong><?php echo htmlspecialchars(substr($conv['dernier_message'], 0, 80)); ?></strong>
                                <?php else: ?>
                                    <?php echo htmlspecialchars(substr($conv['dernier_message'], 0, 80)); ?>
                                <?php endif; ?>
                                <?php if (strlen($conv['dernier_message']) > 80): ?>...<?php endif; ?>
                                <?php if ($conv['non_lus'] > 0): ?>
                                    <span class="unread-badge"><?php echo $conv['non_lus']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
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
