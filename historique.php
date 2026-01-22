<?php
/**
 * GMAO - Historique de maintenance
 */

require_once 'config.php';
require_login();

$filter_equipement = $_GET['equipement'] ?? '';
$filter_type = $_GET['type'] ?? '';

$sql = "SELECT h.*, i.nom as equipement_nom, i.numero_inventaire, di.numero_demande
    FROM historique h
    JOIN inventaire i ON h.id_equipement = i.id_equipement
    LEFT JOIN demande_intervention di ON h.id_intervention = di.id_demande
    WHERE 1=1";
$params = [];

if ($filter_equipement) { $sql .= " AND h.id_equipement = ?"; $params[] = $filter_equipement; }
if ($filter_type) { $sql .= " AND h.type_maintenance = ?"; $params[] = $filter_type; }

$sql .= " ORDER BY h.date_intervention DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$historique = $stmt->fetchAll();

$equipements = $pdo->query("SELECT id_equipement, nom FROM inventaire ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique - GMAO</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fas fa-history"></i> Historique de maintenance</h1>
                </div>
            </div>
            
            <div class="card">
                <form method="GET" class="search-bar">
                    <select name="equipement" class="form-control filter-select">
                        <option value="">Tous les équipements</option>
                        <?php foreach ($equipements as $e): ?>
                        <option value="<?php echo $e['id_equipement']; ?>" <?php echo $filter_equipement == $e['id_equipement'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(substr($e['nom'], 0, 40)); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="type" class="form-control filter-select">
                        <option value="">Tous types</option>
                        <option value="corrective" <?php echo $filter_type === 'corrective' ? 'selected' : ''; ?>>Corrective</option>
                        <option value="preventive" <?php echo $filter_type === 'preventive' ? 'selected' : ''; ?>>Préventive</option>
                        <option value="installation" <?php echo $filter_type === 'installation' ? 'selected' : ''; ?>>Installation</option>
                        <option value="controle" <?php echo $filter_type === 'controle' ? 'selected' : ''; ?>>Contrôle</option>
                    </select>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
                    <a href="historique.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Interventions (<?php echo count($historique); ?>)</h3>
                </div>
                
                <?php if (empty($historique)): ?>
                <div class="empty-state"><i class="fas fa-inbox"></i><h3>Aucun historique</h3></div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Date</th><th>Équipement</th><th>Type</th><th>Description</th><th>Technicien</th><th>Coût</th><th>Résultat</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historique as $h): ?>
                            <tr>
                                <td><?php echo format_date($h['date_intervention']); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars(substr($h['equipement_nom'], 0, 25)); ?></strong>
                                    <br><small><?php echo $h['numero_inventaire']; ?></small>
                                </td>
                                <td><span class="badge badge-primary"><?php echo ucfirst($h['type_maintenance']); ?></span></td>
                                <td><?php echo htmlspecialchars(substr($h['description'], 0, 50)); ?>...</td>
                                <td><?php echo $h['technicien_nom'] ?: $h['prestataire_externe'] ?: '-'; ?></td>
                                <td><?php echo format_price($h['cout']); ?></td>
                                <td>
                                    <?php 
                                    $resultClass = ['succes' => 'success', 'echec' => 'danger', 'partiel' => 'warning'];
                                    ?>
                                    <span class="badge badge-<?php echo $resultClass[$h['resultat']] ?? 'secondary'; ?>">
                                        <?php echo ucfirst($h['resultat']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
