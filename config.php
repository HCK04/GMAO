<?php
/**
 * GMAO - Configuration et connexion à la base de données
 * 
 * Ce fichier contient les paramètres de connexion à la base de données
 * et initialise la connexion PDO avec gestion des erreurs.
 */

// ============================================
// Configuration de la base de données
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'gmao');
define('DB_USER', 'root');
define('DB_PASS', ''); // Mot de passe vide par défaut pour XAMPP

// ============================================
// Configuration de l'application
// ============================================
define('APP_NAME', 'GMAO Hospitalier');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/Projet GMAO aya');

// ============================================
// Configuration des sessions
// ============================================
session_start();

// ============================================
// Connexion à la base de données (PDO)
// ============================================
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // En production, ne pas afficher les détails de l'erreur
    die("Erreur de connexion à la base de données. Veuillez contacter l'administrateur.");
}

// ============================================
// Fonctions utilitaires
// ============================================

/**
 * Nettoie les données entrées par l'utilisateur
 * @param string $data - Données à nettoyer
 * @return string - Données nettoyées
 */
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Vérifie si l'utilisateur est connecté
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 * @param string|array $roles - Rôle(s) autorisé(s)
 * @return bool
 */
function has_role($roles) {
    if (!is_logged_in()) return false;
    
    if (is_array($roles)) {
        return in_array($_SESSION['user_role'], $roles);
    }
    return $_SESSION['user_role'] === $roles;
}

/**
 * Redirige vers une page si l'utilisateur n'est pas connecté
 * @param string $redirect - URL de redirection
 */
function require_login($redirect = 'login.php') {
    if (!is_logged_in()) {
        header("Location: $redirect");
        exit();
    }
}

/**
 * Redirige vers une page si l'utilisateur n'a pas le bon rôle
 * @param string|array $roles - Rôle(s) autorisé(s)
 * @param string $redirect - URL de redirection
 */
function require_role($roles, $redirect = 'dashboard.php') {
    require_login();
    if (!has_role($roles)) {
        $_SESSION['error'] = "Vous n'avez pas les droits pour accéder à cette page.";
        header("Location: $redirect");
        exit();
    }
}

/**
 * Affiche un message flash et le supprime de la session
 * @param string $type - Type de message (success, danger, warning, info)
 * @return string|null - HTML du message ou null
 */
function flash_message($type) {
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return "<div class='alert alert-$type'><i class='fas fa-info-circle'></i> $message</div>";
    }
    return null;
}

/**
 * Génère un numéro unique pour les demandes
 * @param string $prefix - Préfixe du numéro
 * @return string
 */
function generate_number($prefix = 'DT') {
    return $prefix . '-' . date('Y') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
}

/**
 * Formate une date en français
 * @param string $date - Date à formater
 * @param string $format - Format de sortie
 * @return string
 */
function format_date($date, $format = 'd/m/Y') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

/**
 * Formate un prix en dirhams
 * @param float $price - Prix à formater
 * @return string
 */
function format_price($price) {
    if (empty($price)) return '-';
    return number_format($price, 2, ',', ' ') . ' DH';
}

/**
 * Traduit le statut en français
 * @param string $status - Statut à traduire
 * @return string
 */
function translate_status($status) {
    $translations = [
        'nouvelle' => 'Nouvelle',
        'en_cours' => 'En cours',
        'en_attente_pieces' => 'En attente pièces',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée'
    ];
    return $translations[$status] ?? $status;
}

/**
 * Traduit la priorité en français
 * @param string $priority - Priorité à traduire
 * @return string
 */
function translate_priority($priority) {
    $translations = [
        'basse' => 'Basse',
        'normale' => 'Normale',
        'haute' => 'Haute',
        'urgente' => 'Urgente'
    ];
    return $translations[$priority] ?? $priority;
}

/**
 * Traduit l'état de l'équipement en français
 * @param string $state - État à traduire
 * @return string
 */
function translate_state($state) {
    $translations = [
        'en_service' => 'En service',
        'en_panne' => 'En panne',
        'en_maintenance' => 'En maintenance',
        'reforme' => 'Réformé',
        'stock' => 'En stock'
    ];
    return $translations[$state] ?? $state;
}

/**
 * Traduit le rôle en français
 * @param string $role - Rôle à traduire
 * @return string
 */
function translate_role($role) {
    $translations = [
        'administrateur' => 'Administrateur',
        'technicien' => 'Technicien',
        'utilisateur' => 'Utilisateur'
    ];
    return $translations[$role] ?? $role;
}
?>
