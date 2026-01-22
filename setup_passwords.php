<?php
/**
 * GMAO - Script de mise à jour des mots de passe
 * 
 * Exécutez ce script UNE FOIS pour corriger les mots de passe.
 * Ensuite, supprimez ce fichier pour des raisons de sécurité.
 */

require_once 'config.php';

echo "<h2>Mise à jour des mots de passe</h2>";

// Générer le hash correct pour "123456"
$password = '123456';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<p>Nouveau hash pour '$password': <code>$hash</code></p>";

try {
    // Mettre à jour tous les utilisateurs avec le bon hash
    $stmt = $pdo->prepare("UPDATE personne SET mot_de_passe = ?");
    $stmt->execute([$hash]);
    
    $count = $stmt->rowCount();
    echo "<div style='color: green; padding: 15px; background: #d4edda; border-radius: 5px; margin: 20px 0;'>";
    echo "<strong>✅ Succès!</strong> $count utilisateurs mis à jour.";
    echo "</div>";
    
    echo "<h3>Comptes de test:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin@gmao.ma / 123456</li>";
    echo "<li><strong>Technicien:</strong> m.chakir@hopital-rabat.ma / 123456</li>";
    echo "<li><strong>Utilisateur:</strong> s.alaoui@hopital-rabat.ma / 123456</li>";
    echo "</ul>";
    
    echo "<p><a href='login.php' style='color: blue;'>➡️ Aller à la page de connexion</a></p>";
    
    echo "<div style='color: #856404; padding: 15px; background: #fff3cd; border-radius: 5px; margin-top: 20px;'>";
    echo "<strong>⚠️ Important:</strong> Supprimez ce fichier (setup_passwords.php) après utilisation!";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='color: red; padding: 15px; background: #f8d7da; border-radius: 5px;'>";
    echo "<strong>❌ Erreur:</strong> " . $e->getMessage();
    echo "</div>";
}
?>
