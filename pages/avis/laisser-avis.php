<?php
/**
 * Page pour laisser un avis après un trajet
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

$currentUser = getCurrentUser();
$trajet_id = isset($_GET['trajet']) ? (int)$_GET['trajet'] : 0;
$evalue_id = isset($_GET['user']) ? (int)$_GET['user'] : 0;

if ($trajet_id <= 0 || $evalue_id <= 0) {
    header('Location: mes-reservations.php');
    exit();
}

try {
    $conn = getConnection();
    
    // Récupérer les infos du trajet et vérifier l'éligibilité
    $stmt = $conn->prepare("
        SELECT t.*, u.prenom, u.nom,
               (SELECT COUNT(*) FROM reservations r 
                WHERE r.trajet_id = t.id 
                AND r.passager_id = ? 
                AND r.statut = 'confirmee') as est_passager,
               (CASE WHEN t.conducteur_id = ? THEN 1 ELSE 0 END) as est_conducteur
        FROM trajets t
        JOIN utilisateurs u ON u.id = ?
        WHERE t.id = ?
    ");
    $stmt->execute([$currentUser['id'], $currentUser['id'], $evalue_id, $trajet_id]);
    $trajet = $stmt->fetch();
    
    if (!$trajet) {
        closeConnection($conn);
        header('Location: mes-reservations.php?error=trajet_introuvable');
        exit();
    }
    
    // Vérifier que l'utilisateur peut donner un avis
    if ($trajet['est_passager'] == 0 && $trajet['est_conducteur'] == 0) {
        closeConnection($conn);
        header('Location: mes-reservations.php?error=non_autorise');
        exit();
    }
    
    // Vérifier que le trajet est terminé
    $date_trajet = new DateTime($trajet['date_depart']);
    $now = new DateTime();
    if ($date_trajet >= $now) {
        closeConnection($conn);
        header('Location: mes-reservations.php?error=trajet_non_termine');
        exit();
    }
    
    // Vérifier si un avis a déjà été donné
    $stmt = $conn->prepare("
        SELECT * FROM avis 
        WHERE trajet_id = ? AND evaluateur_id = ? AND evalue_id = ?
    ");
    $stmt->execute([$trajet_id, $currentUser['id'], $evalue_id]);
    $avis_existant = $stmt->fetch();
    
    if ($avis_existant) {
        closeConnection($conn);
        header('Location: mes-reservations.php?error=avis_deja_donne');
        exit();
    }
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    die('Erreur lors de la vérification.');
}

// Traiter l'envoi de l'avis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = isset($_POST['note']) ? (int)$_POST['note'] : 0;
    $commentaire = trim($_POST['commentaire'] ?? '');
    
    if ($note < 1 || $note > 5) {
        $error = "La note doit être entre 1 et 5 étoiles.";
    } else {
        try {
            $conn = getConnection();
            
            $stmt = $conn->prepare("
                INSERT INTO avis (trajet_id, evaluateur_id, evalue_id, note, commentaire, date_creation)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$trajet_id, $currentUser['id'], $evalue_id, $note, $commentaire]);
            
            closeConnection($conn);
            
            header('Location: mes-reservations.php?success=avis_envoye');
            exit();
            
        } catch (PDOException $e) {
            $error = "Erreur lors de l'envoi de l'avis.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laisser un avis - Covoiturage</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            width: 100%;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.5s ease;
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

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .header p {
            color: #666;
            font-size: 16px;
        }

        .user-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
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
        }

        .user-details h3 {
            color: #333;
            margin-bottom: 5px;
        }

        .user-details p {
            color: #666;
            font-size: 14px;
        }

        .rating-section {
            margin-bottom: 30px;
        }

        .rating-section label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .stars {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 20px;
        }

        .star {
            font-size: 50px;
            color: #e0e0e0;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .star:hover,
        .star.active {
            color: #ffc107;
            transform: scale(1.1);
        }

        .rating-text {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            font-family: inherit;
            resize: vertical;
            min-height: 120px;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-group textarea:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .char-count {
            text-align: right;
            font-size: 13px;
            color: #999;
            margin-top: 5px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        input[type="radio"] {
            display: none;
        }

        @media (max-width: 768px) {
            .card {
                padding: 25px;
            }

            .stars {
                gap: 5px;
            }

            .star {
                font-size: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1><i class="fas fa-star" style="color: #ffc107;"></i> Laisser un avis</h1>
                <p>Votre avis aide la communauté</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="user-info">
                <div class="avatar">
                    <?php echo strtoupper(substr($trajet['prenom'], 0, 1) . substr($trajet['nom'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h3><?php echo htmlspecialchars($trajet['prenom'] . ' ' . $trajet['nom']); ?></h3>
                    <p>
                        <?php if ($trajet['est_conducteur']): ?>
                            <i class="fas fa-user"></i> Passager du trajet
                        <?php else: ?>
                            <i class="fas fa-steering-wheel"></i> Conducteur du trajet
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <form method="POST" id="avisForm">
                <div class="rating-section">
                    <label>Note <span style="color: red;">*</span></label>
                    <div class="stars" id="starsContainer">
                        <i class="fas fa-star star" data-rating="1"></i>
                        <i class="fas fa-star star" data-rating="2"></i>
                        <i class="fas fa-star star" data-rating="3"></i>
                        <i class="fas fa-star star" data-rating="4"></i>
                        <i class="fas fa-star star" data-rating="5"></i>
                    </div>
                    <input type="hidden" name="note" id="noteInput" required>
                    <div class="rating-text" id="ratingText">Cliquez pour noter</div>
                </div>

                <div class="form-group">
                    <label for="commentaire">Commentaire (optionnel)</label>
                    <textarea name="commentaire" 
                              id="commentaire" 
                              placeholder="Partagez votre expérience..."
                              maxlength="500"></textarea>
                    <div class="char-count">
                        <span id="charCount">0</span>/500 caractères
                    </div>
                </div>

                <div class="btn-group">
                    <a href="mes-reservations.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                        <i class="fas fa-check"></i> Publier l'avis
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const stars = document.querySelectorAll('.star');
        const noteInput = document.getElementById('noteInput');
        const ratingText = document.getElementById('ratingText');
        const submitBtn = document.getElementById('submitBtn');
        const commentaire = document.getElementById('commentaire');
        const charCount = document.getElementById('charCount');
        
        const ratingMessages = {
            1: '⭐ Très mauvaise expérience',
            2: '⭐⭐ Expérience décevante',
            3: '⭐⭐⭐ Expérience correcte',
            4: '⭐⭐⭐⭐ Bonne expérience',
            5: '⭐⭐⭐⭐⭐ Excellente expérience !'
        };

        let selectedRating = 0;

        stars.forEach(star => {
            star.addEventListener('click', function() {
                selectedRating = parseInt(this.getAttribute('data-rating'));
                noteInput.value = selectedRating;
                updateStars(selectedRating);
                ratingText.textContent = ratingMessages[selectedRating];
                submitBtn.disabled = false;
            });

            star.addEventListener('mouseenter', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                updateStars(rating);
            });
        });

        document.getElementById('starsContainer').addEventListener('mouseleave', function() {
            updateStars(selectedRating);
        });

        function updateStars(rating) {
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
        }

        // Compteur de caractères
        commentaire.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });
    </script>
</body>
</html>
