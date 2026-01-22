<?php
/**
 * GMAO - Profil utilisateur
 */

require_once 'config.php';
require_login();

$success = '';
$error = '';

// Récupérer les infos utilisateur
$stmt = $pdo->prepare("SELECT * FROM personne WHERE id_personne = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $telephone = clean_input($_POST['telephone']);
        $stmt = $pdo->prepare("UPDATE personne SET telephone = ? WHERE id_personne = ?");
        $stmt->execute([$telephone, $_SESSION['user_id']]);
        $success = "Profil mis à jour.";
        $user['telephone'] = $telephone;
    }
    
    if (isset($_POST['update_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['mot_de_passe'])) {
            $error = "Mot de passe actuel incorrect.";
        } elseif ($new !== $confirm) {
            $error = "Les mots de passe ne correspondent pas.";
        } elseif (strlen($new) < 6) {
            $error = "Le mot de passe doit contenir au moins 6 caractères.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE personne SET mot_de_passe = ? WHERE id_personne = ?");
            $stmt->execute([$hash, $_SESSION['user_id']]);
            $success = "Mot de passe modifié avec succès.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-user-circle"></i> Mon Profil</h1>
            </div>
            
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
                <!-- Informations du profil -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-id-card"></i> Informations</h3></div>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Nom complet</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rôle</label>
                            <input type="text" class="form-control" value="<?php echo translate_role($user['role']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['service']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="text" name="telephone" class="form-control" value="<?php echo htmlspecialchars($user['telephone']); ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Mettre à jour
                        </button>
                    </form>
                </div>
                
                <!-- Changer mot de passe -->
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-lock"></i> Changer le mot de passe</h3></div>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label required">Mot de passe actuel</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Nouveau mot de passe</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Confirmer</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" name="update_password" class="btn btn-warning">
                            <i class="fas fa-key"></i> Changer le mot de passe
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Statistiques -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar"></i> Mes activités</h3></div>
                <?php
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM demande_intervention WHERE id_demandeur = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $mes_demandes = $stmt->fetch()['total'];
                
                if (has_role(['administrateur', 'technicien'])) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM demande_intervention WHERE id_technicien = ? AND statut = 'terminee'");
                    $stmt->execute([$_SESSION['user_id']]);
                    $interventions_terminees = $stmt->fetch()['total'];
                }
                ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div class="stat-info"><h3><?php echo $mes_demandes; ?></h3><p>Mes demandes</p></div>
                    </div>
                    <?php if (has_role(['administrateur', 'technicien'])): ?>
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="fas fa-check"></i></div>
                        <div class="stat-info"><h3><?php echo $interventions_terminees; ?></h3><p>Interventions terminées</p></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
