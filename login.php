<?php
/**
 * GMAO - Page de connexion
 */

require_once 'config.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM personne WHERE email = ? AND actif = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['mot_de_passe'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id_personne'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_service'] = $user['service'];
                
                $pdo->prepare("UPDATE personne SET derniere_connexion = NOW() WHERE id_personne = ?")->execute([$user['id_personne']]);
                header('Location: dashboard.php');
                exit();
            } else {
                $error = "Email ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            $error = "Erreur de connexion.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box">
            <div class="login-header">
                <i class="fas fa-heartbeat"></i>
                <h1>GMAO Hospitalier</h1>
                <p>Connectez-vous pour accéder au système</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" 
                        placeholder="votre@email.ma"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                        required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Mot de passe</label>
                    <input type="password" id="password" name="password" class="form-control" 
                        placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    Se connecter <i class="fas fa-arrow-right"></i>
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 24px;">
                <a href="index.html" style="color: var(--text-muted); font-size: 0.9rem;">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
            
            <div style="margin-top: 24px; padding: 16px; background: var(--primary-50); border-radius: 10px; font-size: 0.8rem;">
                <p style="margin: 0 0 8px 0; color: var(--primary-dark); font-weight: 600;">
                    <i class="fas fa-info-circle"></i> Comptes de démonstration
                </p>
                <p style="margin: 0; color: var(--text-secondary); line-height: 1.6;">
                    <strong>Email:</strong> admin@gmao.ma<br>
                    <strong>Mot de passe:</strong> 123456
                </p>
            </div>
        </div>
    </div>
</body>
</html>
