<?php
/**
 * Page d'administration - Gestion des utilisateurs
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

$success = '';
$error = '';

// Gérer les messages
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'utilisateur_bloque':
            $success = 'Utilisateur bloqué avec succès.';
            break;
        case 'utilisateur_debloque':
            $success = 'Utilisateur débloqué avec succès.';
            break;
        case 'utilisateur_supprime':
            $success = 'Utilisateur supprimé avec succès.';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'utilisateur_introuvable':
            $error = 'Utilisateur introuvable.';
            break;
        case 'action_non_autorisee':
            $error = 'Action non autorisée.';
            break;
        case 'erreur_traitement':
            $error = 'Une erreur est survenue lors du traitement.';
            break;
    }
}

// Récupérer les filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Récupérer tous les utilisateurs
try {
    $conn = getConnection();
    
    $sql = "SELECT * FROM utilisateurs WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if ($filter_status === 'active') {
        $sql .= " AND statut = 'actif'";
    } elseif ($filter_status === 'blocked') {
        $sql .= " AND statut = 'bloque'";
    }
    
    $sql .= " ORDER BY date_inscription DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll();
    
    // Statistiques
    $stmt_stats = $conn->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'actif' THEN 1 ELSE 0 END) as actifs,
            SUM(CASE WHEN statut = 'bloque' THEN 1 ELSE 0 END) as bloques,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins
        FROM utilisateurs
    ");
    $stmt_stats->execute();
    $stats = $stmt_stats->fetch();
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    $error = 'Erreur lors de la récupération des utilisateurs.';
    $utilisateurs = [];
    $stats = ['total' => 0, 'actifs' => 0, 'bloques' => 0, 'admins' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Covoiturage</title>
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
            max-width: 1400px;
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

        .admin-badge {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            margin-left: 10px;
        }

        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-header {
            background: white;
            border-radius: 20px;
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

        .page-header p {
            color: #666;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .stat-icon.total {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon.active {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
        }

        .stat-icon.blocked {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
        }

        .stat-icon.admin {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-info h3 {
            font-size: 32px;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
        }

        .filters-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .filters-form {
            display: grid;
            grid-template-columns: 1fr auto auto;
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

        .form-group input,
        .form-group select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .users-table {
            background: white;
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 20px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }

        td {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }

        .user-details h4 {
            margin-bottom: 3px;
            color: #333;
        }

        .user-details p {
            color: #999;
            font-size: 13px;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge.actif {
            background: #d4edda;
            color: #155724;
        }

        .badge.bloque {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.admin {
            background: #f093fb;
            color: white;
        }

        .badge.utilisateur {
            background: #cce5ff;
            color: #004085;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-block {
            background: #fff3cd;
            color: #856404;
        }

        .btn-block:hover {
            background: #ffc107;
            transform: scale(1.1);
        }

        .btn-unblock {
            background: #d4edda;
            color: #155724;
        }

        .btn-unblock:hover {
            background: #28a745;
            color: white;
            transform: scale(1.1);
        }

        .btn-delete {
            background: #f8d7da;
            color: #721c24;
        }

        .btn-delete:hover {
            background: #dc3545;
            color: white;
            transform: scale(1.1);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 60px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .filters-form {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="../../accueil.php" class="logo">
                <i class="fas fa-shield-alt"></i>
                <span>Administration</span>
                <span class="admin-badge">ADMIN</span>
            </a>
            
            <div class="nav-links">
                <a href="../../accueil.php"><i class="fas fa-home"></i> Retour au site</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>
                <i class="fas fa-users-cog"></i>
                Gestion des utilisateurs
            </h1>
            <p>Bloquer, débloquer ou supprimer des utilisateurs</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total utilisateurs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon active">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['actifs']; ?></h3>
                    <p>Comptes actifs</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blocked">
                    <i class="fas fa-ban"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['bloques']; ?></h3>
                    <p>Comptes bloqués</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon admin">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['admins']; ?></h3>
                    <p>Administrateurs</p>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters-section">
            <form class="filters-form" method="GET" action="admin.php">
                <div class="form-group">
                    <label for="search">Rechercher</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           placeholder="Nom, prénom ou email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Tous</option>
                        <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Actifs</option>
                        <option value="blocked" <?php echo $filter_status === 'blocked' ? 'selected' : ''; ?>>Bloqués</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Rechercher
                </button>
            </form>
        </div>

        <!-- Table des utilisateurs -->
        <div class="users-table">
            <?php if (empty($utilisateurs)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>Aucun utilisateur trouvé</h3>
                    <p>Modifiez vos critères de recherche</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Inscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $user): 
                            $initiales = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
                            $date_inscription = new DateTime($user['date_inscription']);
                        ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar"><?php echo $initiales; ?></div>
                                        <div class="user-details">
                                            <h4><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h4>
                                            <p>ID: <?php echo $user['id']; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['tel']); ?></td>
                                <td>
                                    <span class="badge <?php echo $user['role']; ?>">
                                        <?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['statut']; ?>">
                                        <?php echo ucfirst($user['statut']); ?>
                                    </span>
                                </td>
                                <td><?php echo $date_inscription->format('d/m/Y'); ?></td>
                                <td>
                                    <?php if ($user['id'] != $currentUser['id']): ?>
                                        <div class="actions">
                                            <?php if ($user['statut'] === 'actif'): ?>
                                                <button onclick="bloquerUtilisateur(<?php echo $user['id']; ?>)" 
                                                        class="btn-action btn-block" 
                                                        title="Bloquer l'utilisateur">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            <?php else: ?>
                                                <button onclick="debloquerUtilisateur(<?php echo $user['id']; ?>)" 
                                                        class="btn-action btn-unblock" 
                                                        title="Débloquer l'utilisateur">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="supprimerUtilisateur(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>')" 
                                                    class="btn-action btn-delete" 
                                                    title="Supprimer l'utilisateur">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #999; font-size: 12px;">Votre compte</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function bloquerUtilisateur(userId) {
            if (confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ? Il ne pourra plus se connecter.')) {
                window.location.href = `admin-action.php?action=bloquer&id=${userId}`;
            }
        }

        function debloquerUtilisateur(userId) {
            if (confirm('Êtes-vous sûr de vouloir débloquer cet utilisateur ?')) {
                window.location.href = `admin-action.php?action=debloquer&id=${userId}`;
            }
        }

        function supprimerUtilisateur(userId, userName) {
            if (confirm(`⚠️ ATTENTION ⚠️\n\nÊtes-vous sûr de vouloir supprimer définitivement l'utilisateur "${userName}" ?\n\nCette action est IRRÉVERSIBLE et supprimera :\n- Le compte utilisateur\n- Tous ses trajets\n- Toutes ses réservations\n- Tous ses messages\n- Tous ses avis`)) {
                window.location.href = `admin-action.php?action=supprimer&id=${userId}`;
            }
        }
    </script>
</body>
</html>
