<?php
/**
 * Fichier d'authentification
 * Gestion de la connexion, inscription et déconnexion des utilisateurs
 */

// Inclure la configuration
require_once __DIR__ . '/config/config.php';

/**
 * Inscription d'un nouvel utilisateur
 */
function registerUser($nom, $prenom, $email, $password, $tel = null, $genre = null, $nickname = null) {
    try {
        $conn = getConnection();
        
        // Vérifier si l'email existe déjà
        $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Cet email est déjà utilisé.'];
        }
        
        // Hasher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer le nouvel utilisateur
        $stmt = $conn->prepare("
            INSERT INTO utilisateurs (nom, prenom, email, mdp, tel, genre, nickname) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$nom, $prenom, $email, $hashedPassword, $tel, $genre, $nickname]);
        
        closeConnection($conn);
        
        return ['success' => true, 'message' => 'Inscription réussie!'];
        
    } catch(PDOException $e) {
        return ['success' => false, 'message' => 'Erreur lors de l\'inscription: ' . $e->getMessage()];
    }
}

/**
 * Connexion d'un utilisateur
 */
function loginUser($email, $password) {
    try {
        $conn = getConnection();
        
        // Récupérer l'utilisateur par email
        $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
        }
        
        // Vérifier le mot de passe
        if (!password_verify($password, $user['mdp'])) {
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect.'];
        }
        
        // Vérifier que le compte n'est pas bloqué
        if (isset($user['statut']) && $user['statut'] === 'bloque') {
            return ['success' => false, 'message' => 'Votre compte a été bloqué par un administrateur. Veuillez contacter le support.'];
        }
        
        // Créer la session utilisateur
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_nickname'] = $user['nickname'] ?? '';
        $_SESSION['user_genre'] = $user['genre'] ?? null;
        $_SESSION['user_role'] = $user['role'] ?? 'utilisateur';
        $_SESSION['logged_in'] = true;
        
        closeConnection($conn);
        
        return ['success' => true, 'message' => 'Connexion réussie!', 'user' => $user];
        
    } catch(PDOException $e) {
        return ['success' => false, 'message' => 'Erreur lors de la connexion: ' . $e->getMessage()];
    }
}

/**
 * Déconnexion d'un utilisateur
 */
function logoutUser() {
    // Détruire toutes les variables de session
    $_SESSION = array();
    
    // Détruire le cookie de session
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Détruire la session
    session_destroy();
    
    return ['success' => true, 'message' => 'Déconnexion réussie!'];
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Obtenir les informations de l'utilisateur connecté
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    // Si le rôle n'est pas en session, le récupérer de la base de données
    if (!isset($_SESSION['user_role'])) {
        try {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT role, statut FROM utilisateurs WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            closeConnection($conn);
            
            if ($user) {
                $_SESSION['user_role'] = $user['role'] ?? 'utilisateur';
                $_SESSION['user_statut'] = $user['statut'] ?? 'actif';
            }
        } catch (PDOException $e) {
            // En cas d'erreur, utiliser les valeurs par défaut
            $_SESSION['user_role'] = 'utilisateur';
        }
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'email' => $_SESSION['user_email'] ?? null,
        'nom' => $_SESSION['user_nom'] ?? null,
        'prenom' => $_SESSION['user_prenom'] ?? null,
        'nickname' => $_SESSION['user_nickname'] ?? null,
        'genre' => $_SESSION['user_genre'] ?? null,
        'role' => $_SESSION['user_role'] ?? 'utilisateur'
    ];
}

/**
 * Rediriger si non connecté
 */
function requireLogin($redirectUrl = 'login.html') {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectUrl);
        exit();
    }
}

/**
 * Récupérer un utilisateur par son ID
 */
function getUserById($userId) {
    try {
        $conn = getConnection();
        
        $stmt = $conn->prepare("SELECT id, nom, prenom, email, tel, genre, nickname FROM utilisateurs WHERE id = ?");
        $stmt->execute([$userId]);
        
        $user = $stmt->fetch();
        
        closeConnection($conn);
        
        return $user ?: null;
        
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Mettre à jour le profil utilisateur
 */
function updateUserProfile($userId, $nom, $prenom, $tel = null, $genre = null, $nickname = null) {
    try {
        $conn = getConnection();
        
        $stmt = $conn->prepare("
            UPDATE utilisateurs 
            SET nom = ?, prenom = ?, tel = ?, genre = ?, nickname = ? 
            WHERE id = ?
        ");
        
        $stmt->execute([$nom, $prenom, $tel, $genre, $nickname, $userId]);
        
        // Mettre à jour la session
        $_SESSION['user_nom'] = $nom;
        $_SESSION['user_prenom'] = $prenom;
        $_SESSION['user_nickname'] = $nickname;
        $_SESSION['user_genre'] = $genre;
        
        closeConnection($conn);
        
        return ['success' => true, 'message' => 'Profil mis à jour avec succès!'];
        
    } catch(PDOException $e) {
        return ['success' => false, 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()];
    }
}

/**
 * Changer le mot de passe
 */
function changePassword($userId, $oldPassword, $newPassword) {
    try {
        $conn = getConnection();
        
        // Vérifier l'ancien mot de passe
        $stmt = $conn->prepare("SELECT mdp FROM utilisateurs WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($oldPassword, $user['mdp'])) {
            return ['success' => false, 'message' => 'Ancien mot de passe incorrect.'];
        }
        
        // Mettre à jour avec le nouveau mot de passe
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $conn->prepare("UPDATE utilisateurs SET mdp = ? WHERE id = ?");
        $updateStmt->execute([$hashedPassword, $userId]);
        
        closeConnection($conn);
        
        return ['success' => true, 'message' => 'Mot de passe changé avec succès!'];
        
    } catch(PDOException $e) {
        return ['success' => false, 'message' => 'Erreur lors du changement de mot de passe: ' . $e->getMessage()];
    }
}
?>
