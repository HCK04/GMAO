<?php
/**
 * GMAO - Gestion des demandes d'intervention
 */

require_once 'config.php';
require_login();

$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';
    
    if ($action === 'add') {
        $id_equipement = $_POST['id_equipement'];
        $description = clean_input($_POST['description']);
        $type_maintenance = clean_input($_POST['type_maintenance']);
        $priorite = clean_input($_POST['priorite']);
        
        try {
            $numero = generate_number('DT');
            $stmt = $pdo->prepare("INSERT INTO demande_intervention (numero_demande, id_demandeur, id_equipement, description, type_maintenance, priorite) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$numero, $_SESSION['user_id'], $id_equipement, $description, $type_maintenance, $priorite]);
            $_SESSION['success'] = "Demande créée: $numero";
            header('Location: demande_intervention.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la création.";
        }
    }
    
    if ($action === 'assign' && has_role(['administrateur', 'technicien'])) {
        $stmt = $pdo->prepare("UPDATE demande_intervention SET id_technicien = ?, statut = 'en_cours', date_prise_en_charge = NOW() WHERE id_demande = ?");
        $stmt->execute([$_POST['id_technicien'], $_POST['id_demande']]);
        $_SESSION['success'] = "Technicien assigné.";
        header('Location: demande_intervention.php');
        exit();
    }
    
    if ($action === 'status' && has_role(['administrateur', 'technicien'])) {
        $statut = clean_input($_POST['statut']);
        if ($statut === 'terminee') {
            $stmt = $pdo->prepare("UPDATE demande_intervention SET statut = ?, date_resolution = NOW() WHERE id_demande = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE demande_intervention SET statut = ?, date_resolution = NULL WHERE id_demande = ?");
        }
        $stmt->execute([$statut, $_POST['id_demande']]);
        $_SESSION['success'] = "Statut mis à jour.";
        header('Location: demande_intervention.php');
        exit();
    }
}

// Filtres
$filter_statut = $_GET['statut'] ?? '';
$filter_priorite = $_GET['priorite'] ?? '';

$sql = "SELECT di.*, CONCAT(dem.prenom, ' ', dem.nom) as demandeur_nom, CONCAT(tech.prenom, ' ', tech.nom) as technicien_nom, i.nom as equipement_nom, i.numero_inventaire
    FROM demande_intervention di
    JOIN personne dem ON di.id_demandeur = dem.id_personne
    LEFT JOIN personne tech ON di.id_technicien = tech.id_personne
    JOIN inventaire i ON di.id_equipement = i.id_equipement WHERE 1=1";
$params = [];

if (has_role('utilisateur')) {
    $sql .= " AND di.id_demandeur = ?";
    $params[] = $_SESSION['user_id'];
}
if ($filter_statut) { $sql .= " AND di.statut = ?"; $params[] = $filter_statut; }
if ($filter_priorite) { $sql .= " AND di.priorite = ?"; $params[] = $filter_priorite; }
$sql .= " ORDER BY CASE di.priorite WHEN 'urgente' THEN 1 WHEN 'haute' THEN 2 WHEN 'normale' THEN 3 ELSE 4 END, di.date_demande DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$demandes = $stmt->fetchAll();

$equipements = $pdo->query("SELECT id_equipement, nom, numero_inventaire FROM inventaire WHERE etat != 'reforme' ORDER BY nom")->fetchAll();
$techniciens = $pdo->query("SELECT id_personne, nom, prenom FROM personne WHERE role = 'technicien' AND actif = 1")->fetchAll();
$show_form = isset($_GET['action']) && $_GET['action'] === 'new';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interventions - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fas fa-tools"></i> Demandes d'intervention</h1>
                </div>
                <a href="demande_intervention.php?action=new" class="btn btn-primary"><i class="fas fa-plus"></i> Nouvelle demande</a>
            </div>
            
            <?php echo flash_message('success'); ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <?php if ($show_form): ?>
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-plus"></i> Nouvelle demande</h3></div>
                <form method="POST">
                    <input type="hidden" name="form_action" value="add">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Équipement</label>
                            <select name="id_equipement" class="form-control" required>
                                <option value="">Sélectionner...</option>
                                <?php foreach ($equipements as $e): ?>
                                <option value="<?php echo $e['id_equipement']; ?>"><?php echo htmlspecialchars($e['nom']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Type</label>
                            <select name="type_maintenance" class="form-control" required>
                                <option value="corrective">Corrective</option>
                                <option value="preventive">Préventive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Priorité</label>
                            <select name="priorite" class="form-control" required>
                                <option value="normale">Normale</option>
                                <option value="basse">Basse</option>
                                <option value="haute">Haute</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Soumettre</button>
                </form>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>N°</th><th>Équipement</th><th>Priorité</th><th>Statut</th><th>Technicien</th><th>Date</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($demandes as $d): ?>
                            <tr>
                                <td><strong><?php echo $d['numero_demande']; ?></strong></td>
                                <td><?php echo htmlspecialchars(substr($d['equipement_nom'], 0, 25)); ?></td>
                                <td><span class="badge priority-<?php echo $d['priorite']; ?>"><?php echo translate_priority($d['priorite']); ?></span></td>
                                <td><span class="badge status-<?php echo $d['statut']; ?>"><?php echo translate_status($d['statut']); ?></span></td>
                                <td><?php echo $d['technicien_nom'] ?: '<em>Non assigné</em>'; ?></td>
                                <td><?php echo format_date($d['date_demande'], 'd/m/Y'); ?></td>
                                <td>
                                    <?php if (has_role(['administrateur', 'technicien']) && !$d['technicien_nom']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="form_action" value="assign">
                                        <input type="hidden" name="id_demande" value="<?php echo $d['id_demande']; ?>">
                                        <select name="id_technicien" class="form-control" style="width:auto;display:inline;padding:3px;">
                                            <?php foreach ($techniciens as $t): ?>
                                            <option value="<?php echo $t['id_personne']; ?>"><?php echo $t['prenom']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-sm btn-primary">OK</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
