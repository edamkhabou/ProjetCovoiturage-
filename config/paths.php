<?php
/**
 * Configuration des chemins de l'application
 * Ce fichier centralise tous les chemins pour faciliter la maintenance
 */

// Chemin racine de l'application
define('ROOT_PATH', dirname(__DIR__));

// Chemins des dossiers
define('CONFIG_PATH', ROOT_PATH . '/config');
define('PAGES_PATH', ROOT_PATH . '/pages');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('SQL_PATH', ROOT_PATH . '/sql');

// Chemins des pages par catégorie
define('AUTH_PATH', PAGES_PATH . '/auth');
define('TRAJETS_PATH', PAGES_PATH . '/trajets');
define('RESERVATIONS_PATH', PAGES_PATH . '/reservations');
define('MESSAGES_PATH', PAGES_PATH . '/messages');
define('AVIS_PATH', PAGES_PATH . '/avis');
define('ADMIN_PATH', PAGES_PATH . '/admin');

// URLs relatives (pour les liens HTML)
define('BASE_URL', '/test/ProjetCovoiturage');
define('PAGES_URL', BASE_URL . '/pages');

// URLs des pages par catégorie
define('AUTH_URL', PAGES_URL . '/auth');
define('TRAJETS_URL', PAGES_URL . '/trajets');
define('RESERVATIONS_URL', PAGES_URL . '/reservations');
define('MESSAGES_URL', PAGES_URL . '/messages');
define('AVIS_URL', PAGES_URL . '/avis');
define('ADMIN_URL', PAGES_URL . '/admin');

// URLs des fichiers spécifiques
$URLS = [
    // Authentification
    'login' => AUTH_URL . '/login.php',
    'register' => AUTH_URL . '/register.html',
    'register_process' => AUTH_URL . '/register.php',
    'logout' => AUTH_URL . '/logout.php',
    
    // Accueil
    'accueil' => BASE_URL . '/accueil.php',
    
    // Trajets
    'proposer_trajet' => TRAJETS_URL . '/proposer-trajet.php',
    'mes_trajets' => TRAJETS_URL . '/mes-trajets.php',
    'trajet_details' => TRAJETS_URL . '/trajet-details.php',
    'supprimer_trajet' => TRAJETS_URL . '/supprimer-trajet.php',
    
    // Réservations
    'mes_reservations' => RESERVATIONS_URL . '/mes-reservations.php',
    'reserver_trajet' => RESERVATIONS_URL . '/reserver-trajet.php',
    'annuler_reservation' => RESERVATIONS_URL . '/annuler-reservation.php',
    'gerer_reservation' => RESERVATIONS_URL . '/gerer-reservation.php',
    
    // Messages
    'messages' => MESSAGES_URL . '/messages.php',
    'conversation' => MESSAGES_URL . '/conversation.php',
    
    // Avis
    'laisser_avis' => AVIS_URL . '/laisser-avis.php',
    'voir_avis' => AVIS_URL . '/voir-avis.php',
    
    // Admin
    'admin' => ADMIN_URL . '/admin.php',
    'admin_action' => ADMIN_URL . '/admin-action.php',
];

// Fonction pour obtenir une URL
function getUrl($page, $params = []) {
    global $URLS;
    
    if (!isset($URLS[$page])) {
        return '#';
    }
    
    $url = $URLS[$page];
    
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    
    return $url;
}

// Fonction pour obtenir le chemin relatif depuis une page
function getRelativePath($from, $to) {
    // Calculer la profondeur du fichier source
    $from_depth = substr_count($from, '/');
    
    // Créer le préfixe ../ nécessaire
    $prefix = str_repeat('../', $from_depth);
    
    return $prefix . $to;
}
