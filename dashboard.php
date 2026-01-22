<?php
/**
 * GMAO - Dashboard (Tableau de bord)
 * 
 * Page principale affichant les statistiques et les dernières activités.
 */

require_once 'config.php';
require_login();

// Récupérer les statistiques
try {
    // Total équipements
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inventaire");
    $total_equipements = $stmt->fetch()['total'];
    
    // Équipements en panne
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM inventaire WHERE etat = 'en_panne'");
    $equipements_panne = $stmt->fetch()['total'];
    
    // Demandes en cours
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM demande_intervention WHERE statut IN ('nouvelle', 'en_cours', 'en_attente_pieces')");
    $demandes_en_cours = $stmt->fetch()['total'];
    
    // Demandes terminées ce mois
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM demande_intervention WHERE statut = 'terminee' AND MONTH(date_resolution) = MONTH(CURRENT_DATE())");
    $demandes_terminees = $stmt->fetch()['total'];
    
    // Dernières demandes d'intervention
    $stmt = $pdo->query("
        SELECT di.*, 
               CONCAT(p.prenom, ' ', p.nom) as demandeur_nom,
               i.nom as equipement_nom
        FROM demande_intervention di
        JOIN personne p ON di.id_demandeur = p.id_personne
        JOIN inventaire i ON di.id_equipement = i.id_equipement
        ORDER BY di.date_demande DESC
        LIMIT 5
    ");
    $dernieres_demandes = $stmt->fetchAll();
    
    // Équipements critiques en panne
    $stmt = $pdo->query("
        SELECT * FROM inventaire 
        WHERE etat IN ('en_panne', 'en_maintenance') AND criticite = 'critique'
        ORDER BY date_modification DESC
        LIMIT 5
    ");
    $equipements_critiques = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Erreur lors du chargement des données.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - GMAO Hospitalier</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-wrapper">
        <?php include 'includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </h1>
                    <div class="breadcrumb">
                        <a href="dashboard.php">Accueil</a>
                        <span>/</span>
                        <span>Tableau de bord</span>
                    </div>
                </div>
                <div>
                    <span style="color: var(--text-secondary);">
                        <i class="fas fa-calendar"></i> 
                        <?php echo date('d/m/Y H:i'); ?>
                    </span>
                </div>
            </div>
            
            <?php echo flash_message('success'); ?>
            <?php echo flash_message('error'); ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_equipements; ?></h3>
                        <p>Équipements totaux</p>
                    </div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $equipements_panne; ?></h3>
                        <p>En panne</p>
                    </div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $demandes_en_cours; ?></h3>
                        <p>Interventions en cours</p>
                    </div>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $demandes_terminees; ?></h3>
                        <p>Terminées ce mois</p>
                    </div>
                </div>
            </div>
            
            <!-- Content Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
                
                <!-- Dernières demandes -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-clipboard-list"></i> Dernières demandes
                        </h3>
                        <a href="demande_intervention.php" class="btn btn-sm btn-outline">
                            Voir tout
                        </a>
                    </div>
                    
                    <?php if (empty($dernieres_demandes)): ?>
                        <div class="empty-state" style="padding: 30px;">
                            <i class="fas fa-inbox"></i>
                            <p>Aucune demande récente</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>N°</th>
                                        <th>Équipement</th>
                                        <th>Priorité</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dernieres_demandes as $demande): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($demande['numero_demande']); ?></strong></td>
                                        <td><?php echo htmlspecialchars(substr($demande['equipement_nom'], 0, 25)); ?>...</td>
                                        <td>
                                            <span class="badge priority-<?php echo $demande['priorite']; ?>">
                                                <?php echo translate_priority($demande['priorite']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge status-<?php echo $demande['statut']; ?>">
                                                <?php echo translate_status($demande['statut']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Équipements critiques -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-exclamation-circle"></i> Équipements critiques
                        </h3>
                        <a href="inventaire.php?etat=en_panne" class="btn btn-sm btn-outline">
                            Voir tout
                        </a>
                    </div>
                    
                    <?php if (empty($equipements_critiques)): ?>
                        <div class="empty-state" style="padding: 30px;">
                            <i class="fas fa-check-circle" style="color: var(--success-color);"></i>
                            <p style="color: var(--success-color);">Tous les équipements critiques sont opérationnels</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Équipement</th>
                                        <th>Localisation</th>
                                        <th>État</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($equipements_critiques as $equip): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars(substr($equip['nom'], 0, 25)); ?></strong></td>
                                        <td><?php echo htmlspecialchars($equip['localisation']); ?></td>
                                        <td>
                                            <span class="badge etat-<?php echo $equip['etat']; ?>">
                                                <?php echo translate_state($equip['etat']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bolt"></i> Actions rapides
                    </h3>
                </div>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="demande_intervention.php?action=new" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Nouvelle demande
                    </a>
                    <?php if (has_role(['administrateur', 'technicien'])): ?>
                    <a href="inventaire.php?action=new" class="btn btn-success">
                        <i class="fas fa-plus"></i> Ajouter équipement
                    </a>
                    <a href="pv_reception.php" class="btn btn-warning">
                        <i class="fas fa-file-signature"></i> PV Réception
                    </a>
                    <?php endif; ?>
                    <a href="historique.php" class="btn btn-secondary">
                        <i class="fas fa-history"></i> Consulter historique
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
