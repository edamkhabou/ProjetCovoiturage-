<?php
/**
 * Page pour proposer un trajet - Nécessite une connexion
 */
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../config/database.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

// Récupérer les informations de l'utilisateur
$currentUser = getCurrentUser();

// Traiter le formulaire de création de trajet
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données du formulaire
    $ville_depart = trim($_POST['ville_depart'] ?? '');
    $ville_arrivee = trim($_POST['ville_arrivee'] ?? '');
    $depart_date = $_POST['depart_date'] ?? '';
    $depart_time = $_POST['depart_time'] ?? '';
    $places_disponibles = (int)($_POST['places_disponibles'] ?? 0);
    $prix = (float)($_POST['prix'] ?? 0);
    $vehicule = trim($_POST['vehicule'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Validation
    if (empty($ville_depart) || empty($ville_arrivee) || empty($depart_date) || empty($depart_time) || $places_disponibles < 1 || $prix < 1) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        // Combiner date et heure pour date_depart
        $date_depart = $depart_date . ' ' . $depart_time . ':00';
        
        try {
            // Obtenir la connexion à la base de données
            $conn = getConnection();
            
            // Insérer le trajet dans la base de données
            $stmt = $conn->prepare("INSERT INTO trajets (conducteur_id, ville_depart, ville_arrivee, date_depart, heure_depart, places_disponibles, prix_par_place, modele_vehicule, description, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'actif')");
            $stmt->execute([$currentUser['id'], $ville_depart, $ville_arrivee, $date_depart, $depart_time, $places_disponibles, $prix, $vehicule, $description]);
            
            // Fermer la connexion
            closeConnection($conn);
            
            // Rediriger vers mes-trajets avec message de succès
            header('Location: mes-trajets.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error = 'Erreur: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposer un trajet - Covoiturage</title>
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
            padding: 20px;
        }

        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            margin: -20px -20px 40px -20px;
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
            max-width: 900px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }

        .page-header h1 {
            font-size: 36px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .page-header p {
            font-size: 18px;
            opacity: 0.95;
        }

        .form-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-section {
            margin-bottom: 35px;
        }

        .form-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #667eea;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }

        .form-section-title i {
            font-size: 24px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #333;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-group label .required {
            color: #dc3545;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
            font-size: 16px;
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group input[type="number"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 12px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-group textarea {
            padding: 12px;
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group select {
            cursor: pointer;
            background-color: white;
        }

        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .checkbox-item:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .checkbox-item.checked {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
        }

        .checkbox-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-right: 10px;
            cursor: pointer;
            accent-color: #667eea;
        }

        .checkbox-item label {
            cursor: pointer;
            margin: 0;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .help-text {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .help-text i {
            color: #667eea;
        }

        .price-preview {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-top: 20px;
            display: none;
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .price-preview .label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .price-preview .amount {
            font-size: 36px;
            font-weight: 700;
        }

        .price-preview .per-person {
            font-size: 14px;
            opacity: 0.9;
            margin-top: 5px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .nav-links {
                display: none;
            }

            .form-card {
                padding: 25px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .checkbox-group {
                grid-template-columns: 1fr;
            }

            .btn-group {
                flex-direction: column;
            }

            .page-header h1 {
                font-size: 28px;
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
                <a href="../trajets/mes-trajets.php"><i class="fas fa-list"></i> Mes trajets</a>
                <a href="../reservations/mes-reservations.php"><i class="fas fa-ticket-alt"></i> Mes réservations</a>
                <a href="../messages/messages.php"><i class="fas fa-comments"></i> Messages</a>
                <a href="../avis/voir-avis.php?user=<?php echo $currentUser['id']; ?>"><i class="fas fa-star"></i> Mes avis</a>
            </div>

            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <?php echo htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']); ?>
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
            <h1><i class="fas fa-plus-circle"></i> Proposer un trajet</h1>
            <p>Partagez votre trajet et faites des économies</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(220, 53, 69, 0.1); border: 2px solid #dc3545; border-radius: 10px; padding: 15px; margin-bottom: 20px; color: #dc3545; text-align: center;">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(40, 167, 69, 0.1); border: 2px solid #28a745; border-radius: 10px; padding: 15px; margin-bottom: 20px; color: #28a745; text-align: center;">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form id="offerForm" method="POST">
                <!-- Section Itinéraire -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-route"></i>
                        <span>Itinéraire</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="ville_depart">
                                Ville de départ <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" id="ville_depart" name="ville_depart" 
                                       placeholder="Ex: Paris" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="ville_arrivee">
                                Ville d'arrivée <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" id="ville_arrivee" name="ville_arrivee" 
                                       placeholder="Ex: Lyon" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Date et Heure -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Date et Heure</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="depart_date">
                                Date de départ <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-calendar"></i>
                                <input type="date" id="depart_date" name="depart_date" 
                                       min="" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="depart_time">
                                Heure de départ <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-clock"></i>
                                <input type="time" id="depart_time" name="depart_time" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Détails du trajet -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-info-circle"></i>
                        <span>Détails du trajet</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="places_disponibles">
                                Places disponibles <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-users"></i>
                                <input type="number" id="places_disponibles" name="places_disponibles" 
                                       min="1" max="8" value="1" required>
                            </div>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i>
                                Nombre de passagers que vous pouvez accueillir
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="prix">
                                Prix par personne (€) <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-euro-sign"></i>
                                <input type="number" id="prix" name="prix" 
                                       min="1" max="200" step="0.5" required>
                            </div>
                            <div class="help-text">
                                <i class="fas fa-lightbulb"></i>
                                Partagez les frais d'essence et de péage
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="vehicule">
                            Véhicule
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-car"></i>
                            <input type="text" id="vehicule" name="vehicule" 
                                   placeholder="Ex: Renault Clio grise">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">
                            Description du trajet
                        </label>
                        <textarea id="description" name="description" 
                                  placeholder="Ajoutez des informations complémentaires sur votre trajet..."></textarea>
                        <div class="help-text">
                            <i class="fas fa-comment"></i>
                            Point de rendez-vous, itinéraire, arrêts prévus, etc.
                        </div>
                    </div>
                </div>

                <!-- Aperçu du prix -->
                <div class="price-preview" id="pricePreview">
                    <div class="label">Gain potentiel</div>
                    <div class="amount" id="totalEarnings">0€</div>
                    <div class="per-person">avec <span id="totalPassengers">0</span> passager(s)</div>
                </div>

                <!-- Boutons -->
                <div class="btn-group">
                    <a href="../../accueil.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i>
                        Publier le trajet
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Définir la date minimum à aujourd'hui
        document.getElementById('depart_date').min = new Date().toISOString().split('T')[0];

        // Calcul automatique du gain potentiel
        const prixInput = document.getElementById('prix');
        const placesInput = document.getElementById('places_disponibles');
        const pricePreview = document.getElementById('pricePreview');
        const totalEarnings = document.getElementById('totalEarnings');
        const totalPassengers = document.getElementById('totalPassengers');

        function updatePricePreview() {
            const prix = parseFloat(prixInput.value) || 0;
            const places = parseInt(placesInput.value) || 0;
            
            if (prix > 0 && places > 0) {
                const total = prix * places;
                totalEarnings.textContent = total.toFixed(2) + '€';
                totalPassengers.textContent = places;
                pricePreview.style.display = 'block';
            } else {
                pricePreview.style.display = 'none';
            }
        }

        prixInput.addEventListener('input', updatePricePreview);
        placesInput.addEventListener('input', updatePricePreview);

        // Validation du formulaire
        document.getElementById('offerForm').addEventListener('submit', function(e) {
            const villeDepart = document.getElementById('ville_depart').value.trim();
            const villeArrivee = document.getElementById('ville_arrivee').value.trim();
            
            // Validation des villes
            if (villeDepart.toLowerCase() === villeArrivee.toLowerCase()) {
                e.preventDefault();
                alert('⚠️ La ville de départ et d\'arrivée ne peuvent pas être identiques');
                return false;
            }
            
            // Validation de la date
            const departDate = new Date(document.getElementById('depart_date').value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (departDate < today) {
                e.preventDefault();
                alert('⚠️ La date de départ ne peut pas être dans le passé');
                return false;
            }

            return true;
        });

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
