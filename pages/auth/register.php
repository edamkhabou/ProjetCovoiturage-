<?php
/**
 * Traitement de l'inscription
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../../auth.php';

// Initialiser les variables
$errors = [];
$success = '';

// Traiter le formulaire si soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer et nettoyer les données
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $tel = trim($_POST['tel'] ?? '');
    $genre = isset($_POST['genre']) ? (int)$_POST['genre'] : null;
    $nickname = trim($_POST['nickname'] ?? '');
    
    // Validation
    if (empty($nom)) {
        $errors[] = 'Le nom est requis.';
    }
    
    if (empty($prenom)) {
        $errors[] = 'Le prénom est requis.';
    }
    
    if (empty($email)) {
        $errors[] = 'L\'email est requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'L\'email n\'est pas valide.';
    }
    
    if (empty($password)) {
        $errors[] = 'Le mot de passe est requis.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    
    if ($password !== $password_confirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    
    // Si pas d'erreurs, inscrire l'utilisateur
    if (empty($errors)) {
        $result = registerUser($nom, $prenom, $email, $password, $tel, $genre, $nickname);
        
        if ($result['success']) {
            // Connecter automatiquement l'utilisateur après l'inscription
            $loginResult = loginUser($email, $password);
            
            if ($loginResult['success']) {
                // Rediriger vers la page d'accueil avec la session active
                header("Location: ../../accueil.php");
                exit();
            } else {
                // Si la connexion automatique échoue, rediriger vers login
                header("Location: login.php?success=" . urlencode("Inscription réussie! Veuillez vous connecter."));
                exit();
            }
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Si des erreurs existent, rediriger vers le formulaire avec les erreurs
if (!empty($errors)) {
    $errorParam = urlencode(json_encode($errors));
    header("Location: register.html?error=" . $errorParam);
    exit();
}

// Si accès direct (GET), rediriger vers le formulaire
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.html");
    exit();
}
?>
