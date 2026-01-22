<?php
/**
 * GMAO - PV de Réception
 */

require_once 'config.php';
require_login();
require_role(['administrateur', 'technicien']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_equipement = $_POST['id_equipement'];
    $numero_pv = clean_input($_POST['numero_pv']) ?: generate_number('PV');
    $date_reception = $_POST['date_reception'];
    $fournisseur = clean_input($_POST['fournisseur']);
    $numero_bon_livraison = clean_input($_POST['numero_bon_livraison']);
    $numero_facture = clean_input($_POST['numero_facture']);
    $conformite = clean_input($_POST['conformite']);
    $observations = clean_input($_POST['observations']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO pv_reception (id_equipement, numero_pv, date_reception, fournisseur, numero_bon_livraison, numero_facture, conformite, observations, receptionnaire_nom, id_receptionnaire) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_equipement, $numero_pv, $date_reception, $fournisseur, $numero_bon_livraison, $numero_facture, $conformite, $observations, $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'], $_SESSION['user_id']]);
        $success = "PV de réception enregistré: $numero_pv";
    } catch (PDOException $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}

$equipements = $pdo->query("SELECT id_equipement, nom, numero_inventaire FROM inventaire ORDER BY nom")->fetchAll();
$pvs = $pdo->query("SELECT pv.*, i.nom as equipement_nom FROM pv_reception pv JOIN inventaire i ON pv.id_equipement = i.id_equipement ORDER BY pv.date_creation DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PV Réception - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title"><i class="fas fa-file-signature"></i> PV de Réception</h1>
            </div>
            
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-plus"></i> Nouveau PV</h3></div>
                <form method="POST">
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
                            <label class="form-label">N° PV</label>
                            <input type="text" name="numero_pv" class="form-control" placeholder="Auto-généré">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Date réception</label>
                            <input type="date" name="date_reception" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Fournisseur</label>
                            <input type="text" name="fournisseur" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">N° Bon de livraison</label>
                            <input type="text" name="numero_bon_livraison" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">N° Facture</label>
                            <input type="text" name="numero_facture" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Conformité</label>
                            <select name="conformite" class="form-control" required>
                                <option value="conforme">Conforme</option>
                                <option value="non_conforme">Non conforme</option>
                                <option value="reserve">Avec réserves</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observations</label>
                        <textarea name="observations" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer le PV</button>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-list"></i> Derniers PV</h3></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>N° PV</th><th>Équipement</th><th>Date</th><th>Fournisseur</th><th>Conformité</th></tr></thead>
                        <tbody>
                            <?php foreach ($pvs as $pv): ?>
                            <tr>
                                <td><strong><?php echo $pv['numero_pv']; ?></strong></td>
                                <td><?php echo htmlspecialchars(substr($pv['equipement_nom'], 0, 30)); ?></td>
                                <td><?php echo format_date($pv['date_reception']); ?></td>
                                <td><?php echo htmlspecialchars($pv['fournisseur']); ?></td>
                                <td>
                                    <?php 
                                    $confClass = ['conforme' => 'success', 'non_conforme' => 'danger', 'reserve' => 'warning'];
                                    ?>
                                    <span class="badge badge-<?php echo $confClass[$pv['conformite']]; ?>"><?php echo ucfirst(str_replace('_', ' ', $pv['conformite'])); ?></span>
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
