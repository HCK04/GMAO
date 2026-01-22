<?php
/**
 * GMAO - Page de déconnexion
 * 
 * Détruit la session et redirige vers la page de connexion.
 */

session_start();

// Détruire toutes les variables de session
$_SESSION = [];

// Détruire le cookie de session
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
header('Location: login.php');
exit();
?>
