<?php
/**
 * Page de conversation avec un contact
 */
require_once __DIR__ . '/../../auth.php';

// Vérifier que l'utilisateur est connecté
requireLogin('../auth/login.php');

$currentUser = getCurrentUser();
$contact_id = isset($_GET['contact']) ? (int)$_GET['contact'] : 0;

if ($contact_id <= 0) {
    header('Location: messages.php');
    exit();
}

try {
    $conn = getConnection();
    
    // Récupérer les infos du contact
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$contact_id]);
    $contact = $stmt->fetch();
    
    if (!$contact) {
        closeConnection($conn);
        header('Location: ../messages/messages.php');
        exit();
    }
    
    // Marquer les messages comme lus
    $stmt = $conn->prepare("
        UPDATE messages 
        SET lu = 1 
        WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0
    ");
    $stmt->execute([$contact_id, $currentUser['id']]);
    
    // Récupérer tous les messages avec ce contact
    $stmt = $conn->prepare("
        SELECT m.*, u.prenom, u.nom
        FROM messages m
        JOIN utilisateurs u ON u.id = m.expediteur_id
        WHERE (m.expediteur_id = ? AND m.destinataire_id = ?)
           OR (m.expediteur_id = ? AND m.destinataire_id = ?)
        ORDER BY m.date_envoi ASC
    ");
    $stmt->execute([$currentUser['id'], $contact_id, $contact_id, $currentUser['id']]);
    $messages = $stmt->fetchAll();
    
    closeConnection($conn);
    
} catch (PDOException $e) {
    die('Erreur lors de la récupération des messages.');
}

// Traiter l'envoi de nouveau message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $nouveau_message = trim($_POST['message']);
    $trajet_id = isset($_POST['trajet_id']) && !empty($_POST['trajet_id']) ? (int)$_POST['trajet_id'] : null;
    
    if (!empty($nouveau_message)) {
        try {
            $conn = getConnection();
            
            $stmt = $conn->prepare("
                INSERT INTO messages (expediteur_id, destinataire_id, trajet_id, message, lu, date_envoi)
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([$currentUser['id'], $contact_id, $trajet_id, $nouveau_message]);
            
            closeConnection($conn);
            
            header('Location: conversation.php?contact=' . $contact_id);
            exit();
            
        } catch (PDOException $e) {
            $error = "Erreur lors de l'envoi du message.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conversation - Covoiturage</title>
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
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .back-btn {
            color: #667eea;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateX(-5px);
        }

        .contact-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #333;
            font-weight: 600;
        }

        .contact-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }

        .chat-container {
            flex: 1;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .messages-area {
            flex: 1;
            background: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
            overflow-y: auto;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .message {
            display: flex;
            margin-bottom: 15px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message.sent {
            justify-content: flex-end;
        }

        .message-bubble {
            max-width: 60%;
            padding: 12px 16px;
            border-radius: 18px;
            position: relative;
        }

        .message.received .message-bubble {
            background: #f1f3f4;
            color: #333;
            border-bottom-left-radius: 4px;
        }

        .message.sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message-text {
            word-wrap: break-word;
            line-height: 1.4;
        }

        .message-time {
            font-size: 11px;
            opacity: 0.7;
            margin-top: 5px;
            display: block;
        }

        .input-area {
            background: white;
            border-radius: 0 0 15px 15px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .message-form {
            display: flex;
            gap: 10px;
        }

        .message-input {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 15px;
            outline: none;
            transition: all 0.3s ease;
        }

        .message-input:focus {
            border-color: #667eea;
        }

        .send-btn {
            width: 50px;
            height: 50px;
            border: none;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .send-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .empty-state {
            text-align: center;
            color: #999;
            padding: 40px 20px;
        }

        .empty-state i {
            font-size: 60px;
            color: #e0e0e0;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .message-bubble {
                max-width: 80%;
            }

            .chat-container {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="../messages/messages.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Retour aux messages
            </a>
            
            <div class="contact-info">
                <div class="contact-avatar">
                    <?php echo strtoupper(substr($contact['prenom'], 0, 1) . substr($contact['nom'], 0, 1)); ?>
                </div>
                <span><?php echo htmlspecialchars($contact['prenom'] . ' ' . $contact['nom']); ?></span>
            </div>
        </div>
    </nav>

    <div class="chat-container">
        <div class="messages-area" id="messagesArea">
            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <p>Aucun message pour le moment</p>
                    <p style="font-size: 14px; margin-top: 10px;">Commencez la conversation !</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): 
                    $is_sent = $msg['expediteur_id'] == $currentUser['id'];
                    $date = new DateTime($msg['date_envoi']);
                ?>
                    <div class="message <?php echo $is_sent ? 'sent' : 'received'; ?>">
                        <div class="message-bubble">
                            <div class="message-text">
                                <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                            </div>
                            <span class="message-time">
                                <?php echo $date->format('d/m/Y H:i'); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="input-area">
            <form method="POST" class="message-form" onsubmit="return validateMessage()">
                <input type="text" 
                       name="message" 
                       id="messageInput"
                       class="message-input" 
                       placeholder="Écrivez votre message..."
                       required
                       autocomplete="off">
                <button type="submit" class="send-btn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-scroll vers le bas
        const messagesArea = document.getElementById('messagesArea');
        messagesArea.scrollTop = messagesArea.scrollHeight;

        // Validation du message
        function validateMessage() {
            const input = document.getElementById('messageInput');
            if (input.value.trim() === '') {
                return false;
            }
            return true;
        }

        // Focus automatique sur l'input
        document.getElementById('messageInput').focus();
    </script>
</body>
</html>
