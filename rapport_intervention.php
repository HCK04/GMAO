<?php
/**
 * GMAO - Rapport d'Intervention (RI)
 */

require_once 'config.php';
require_login();
require_role(['administrateur', 'technicien']);

$error = '';
$success = '';

// Récupérer les interventions assignées au technicien ou toutes pour admin
$sql = "SELECT di.*, i.nom as equipement_nom, CONCAT(p.prenom, ' ', p.nom) as demandeur_nom
    FROM demande_intervention di
    JOIN inventaire i ON di.id_equipement = i.id_equipement
    JOIN personne p ON di.id_demandeur = p.id_personne
    WHERE di.statut IN ('en_cours', 'en_attente_pieces')";

if (has_role('technicien')) {
    $sql .= " AND di.id_technicien = " . $_SESSION['user_id'];
}
$sql .= " ORDER BY di.date_demande DESC";
$interventions = $pdo->query($sql)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_demande = $_POST['id_demande'];
    $rapport = clean_input($_POST['rapport_intervention']);
    $pieces = clean_input($_POST['pieces_utilisees']);
    $cout = $_POST['cout_intervention'] ?: null;
    $statut = clean_input($_POST['statut']);
    
    try {
        // Mettre à jour la demande
        if ($statut === 'terminee') {
            $stmt = $pdo->prepare("UPDATE demande_intervention SET rapport_intervention = ?, pieces_utilisees = ?, cout_intervention = ?, statut = ?, date_resolution = NOW() WHERE id_demande = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE demande_intervention SET rapport_intervention = ?, pieces_utilisees = ?, cout_intervention = ?, statut = ?, date_resolution = NULL WHERE id_demande = ?");
        }
        $stmt->execute([$rapport, $pieces, $cout, $statut, $id_demande]);
        
        // Ajouter à l'historique si terminée
        if ($statut === 'terminee') {
            $inter = $pdo->query("SELECT di.*, i.id_equipement FROM demande_intervention di JOIN inventaire i ON di.id_equipement = i.id_equipement WHERE di.id_demande = $id_demande")->fetch();
            $stmt = $pdo->prepare("INSERT INTO historique (id_equipement, id_intervention, type_maintenance, description, date_intervention, technicien_nom, pieces_changees, cout, resultat) VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, 'succes')");
            $stmt->execute([$inter['id_equipement'], $id_demande, $inter['type_maintenance'], $rapport, $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'], $pieces, $cout]);
        }
        
        $success = "Rapport enregistré avec succès.";
    } catch (PDOException $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Intervention - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-file-medical"></i> Rapport d'Intervention</h1>
            </div>
            
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <?php if (empty($interventions)): ?>
            <div class="card">
                <div class="empty-state">
                    <i class="fas fa-check-circle" style="color: var(--success-color);"></i>
                    <h3>Aucune intervention en cours</h3>
                    <p>Toutes les interventions sont terminées.</p>
                </div>
            </div>
            <?php else: ?>
            
            <?php foreach ($interventions as $inter): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-wrench"></i> <?php echo $inter['numero_demande']; ?> - <?php echo htmlspecialchars(substr($inter['equipement_nom'], 0, 40)); ?>
                    </h3>
                    <span class="badge status-<?php echo $inter['statut']; ?>"><?php echo translate_status($inter['statut']); ?></span>
                </div>
                
                <div style="margin-bottom: 15px; padding: 10px; background: var(--bg-color); border-radius: var(--radius-md);">
                    <p style="margin: 0;"><strong>Demande:</strong> <?php echo htmlspecialchars($inter['description']); ?></p>
                    <small>Par <?php echo $inter['demandeur_nom']; ?> le <?php echo format_date($inter['date_demande'], 'd/m/Y H:i'); ?></small>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="id_demande" value="<?php echo $inter['id_demande']; ?>">
                    
                    <div class="form-group">
                        <label class="form-label required">Rapport d'intervention</label>
                        <textarea name="rapport_intervention" class="form-control" rows="4" required placeholder="Décrivez les actions effectuées..."><?php echo htmlspecialchars($inter['rapport_intervention']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Pièces utilisées</label>
                            <input type="text" name="pieces_utilisees" class="form-control" value="<?php echo htmlspecialchars($inter['pieces_utilisees']); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Coût (DH)</label>
                            <input type="number" step="0.01" name="cout_intervention" class="form-control" value="<?php echo $inter['cout_intervention']; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Statut</label>
                            <select name="statut" class="form-control" required>
                                <option value="en_cours" <?php echo $inter['statut'] === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                <option value="en_attente_pieces" <?php echo $inter['statut'] === 'en_attente_pieces' ? 'selected' : ''; ?>>En attente pièces</option>
                                <option value="terminee">Terminée</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
                </form>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
