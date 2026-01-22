<?php
/**
 * GMAO - Gestion de l'inventaire des équipements
 * 
 * Affiche la liste des équipements et permet d'en ajouter/modifier.
 */

require_once 'config.php';
require_login();

$message = '';
$error = '';

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && has_role(['administrateur', 'technicien'])) {
    $action = $_POST['form_action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id_equipement'] ?? null;
        $nom = clean_input($_POST['nom']);
        $numero_serie = clean_input($_POST['numero_serie']);
        $numero_inventaire = clean_input($_POST['numero_inventaire']);
        $categorie = clean_input($_POST['categorie']);
        $marque = clean_input($_POST['marque']);
        $modele = clean_input($_POST['modele']);
        $fournisseur = clean_input($_POST['fournisseur']);
        $localisation = clean_input($_POST['localisation']);
        $service = clean_input($_POST['service']);
        $date_acquisition = $_POST['date_acquisition'] ?: null;
        $date_mise_service = $_POST['date_mise_service'] ?: null;
        $date_fin_garantie = $_POST['date_fin_garantie'] ?: null;
        $prix_acquisition = $_POST['prix_acquisition'] ?: null;
        $etat = clean_input($_POST['etat']);
        $criticite = clean_input($_POST['criticite']);
        $observations = clean_input($_POST['observations']);
        
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO inventaire (nom, numero_serie, numero_inventaire, categorie, marque, modele, 
                        fournisseur, localisation, service, date_acquisition, date_mise_service, date_fin_garantie,
                        prix_acquisition, etat, criticite, observations)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$nom, $numero_serie, $numero_inventaire, $categorie, $marque, $modele,
                    $fournisseur, $localisation, $service, $date_acquisition, $date_mise_service, $date_fin_garantie,
                    $prix_acquisition, $etat, $criticite, $observations]);
                
                $_SESSION['success'] = "Équipement ajouté avec succès.";
            } else {
                $stmt = $pdo->prepare("
                    UPDATE inventaire SET 
                        nom = ?, numero_serie = ?, numero_inventaire = ?, categorie = ?, marque = ?, modele = ?,
                        fournisseur = ?, localisation = ?, service = ?, date_acquisition = ?, date_mise_service = ?,
                        date_fin_garantie = ?, prix_acquisition = ?, etat = ?, criticite = ?, observations = ?
                    WHERE id_equipement = ?
                ");
                $stmt->execute([$nom, $numero_serie, $numero_inventaire, $categorie, $marque, $modele,
                    $fournisseur, $localisation, $service, $date_acquisition, $date_mise_service, $date_fin_garantie,
                    $prix_acquisition, $etat, $criticite, $observations, $id]);
                
                $_SESSION['success'] = "Équipement modifié avec succès.";
            }
            header('Location: inventaire.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de l'enregistrement: " . $e->getMessage();
        }
    }
    
    // Suppression
    if ($action === 'delete' && has_role('administrateur')) {
        $id = $_POST['id_equipement'];
        try {
            $stmt = $pdo->prepare("DELETE FROM inventaire WHERE id_equipement = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Équipement supprimé avec succès.";
            header('Location: inventaire.php');
            exit();
        } catch (PDOException $e) {
            $error = "Impossible de supprimer cet équipement (lié à des interventions).";
        }
    }
}

// Filtres
$filter_etat = $_GET['etat'] ?? '';
$filter_categorie = $_GET['categorie'] ?? '';
$filter_search = $_GET['search'] ?? '';

// Construction de la requête
$sql = "SELECT * FROM inventaire WHERE 1=1";
$params = [];

if ($filter_etat) {
    $sql .= " AND etat = ?";
    $params[] = $filter_etat;
}
if ($filter_categorie) {
    $sql .= " AND categorie = ?";
    $params[] = $filter_categorie;
}
if ($filter_search) {
    $sql .= " AND (nom LIKE ? OR numero_serie LIKE ? OR numero_inventaire LIKE ?)";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
}

$sql .= " ORDER BY nom ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $equipements = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur lors du chargement des données.";
    $equipements = [];
}

// Équipement à éditer
$edit_equipement = null;
if (isset($_GET['edit']) && has_role(['administrateur', 'technicien'])) {
    $stmt = $pdo->prepare("SELECT * FROM inventaire WHERE id_equipement = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_equipement = $stmt->fetch();
}

$show_form = isset($_GET['action']) && $_GET['action'] === 'new' || $edit_equipement;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaire - GMAO Hospitalier</title>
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
                        <i class="fas fa-clipboard-list"></i> Inventaire des équipements
                    </h1>
                    <div class="breadcrumb">
                        <a href="dashboard.php">Accueil</a>
                        <span>/</span>
                        <span>Inventaire</span>
                    </div>
                </div>
                <?php if (has_role(['administrateur', 'technicien'])): ?>
                <a href="inventaire.php?action=new" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter un équipement
                </a>
                <?php endif; ?>
            </div>
            
            <?php echo flash_message('success'); ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($show_form && has_role(['administrateur', 'technicien'])): ?>
            <!-- Formulaire d'ajout/modification -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-<?php echo $edit_equipement ? 'edit' : 'plus'; ?>"></i>
                        <?php echo $edit_equipement ? 'Modifier l\'équipement' : 'Nouvel équipement'; ?>
                    </h3>
                    <a href="inventaire.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </div>
                
                <form method="POST" action="inventaire.php">
                    <input type="hidden" name="form_action" value="<?php echo $edit_equipement ? 'edit' : 'add'; ?>">
                    <?php if ($edit_equipement): ?>
                        <input type="hidden" name="id_equipement" value="<?php echo $edit_equipement['id_equipement']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Nom de l'équipement</label>
                            <input type="text" name="nom" class="form-control" required
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['nom']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Numéro de série</label>
                            <input type="text" name="numero_serie" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['numero_serie']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Numéro d'inventaire</label>
                            <input type="text" name="numero_inventaire" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['numero_inventaire']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Catégorie</label>
                            <select name="categorie" class="form-control" required>
                                <option value="">Sélectionner...</option>
                                <?php 
                                $categories = ['imagerie', 'laboratoire', 'chirurgie', 'reanimation', 'diagnostic', 'sterilisation', 'autre'];
                                foreach ($categories as $cat): 
                                    $selected = ($edit_equipement && $edit_equipement['categorie'] === $cat) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $cat; ?>" <?php echo $selected; ?>><?php echo ucfirst($cat); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Marque</label>
                            <input type="text" name="marque" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['marque']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Modèle</label>
                            <input type="text" name="modele" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['modele']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Fournisseur</label>
                            <input type="text" name="fournisseur" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['fournisseur']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Localisation</label>
                            <input type="text" name="localisation" class="form-control" required
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['localisation']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service</label>
                            <input type="text" name="service" class="form-control"
                                value="<?php echo $edit_equipement ? htmlspecialchars($edit_equipement['service']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date d'acquisition</label>
                            <input type="date" name="date_acquisition" class="form-control"
                                value="<?php echo $edit_equipement ? $edit_equipement['date_acquisition'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date de mise en service</label>
                            <input type="date" name="date_mise_service" class="form-control"
                                value="<?php echo $edit_equipement ? $edit_equipement['date_mise_service'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fin de garantie</label>
                            <input type="date" name="date_fin_garantie" class="form-control"
                                value="<?php echo $edit_equipement ? $edit_equipement['date_fin_garantie'] : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Prix d'acquisition (DH)</label>
                            <input type="number" step="0.01" name="prix_acquisition" class="form-control"
                                value="<?php echo $edit_equipement ? $edit_equipement['prix_acquisition'] : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">État</label>
                            <select name="etat" class="form-control" required>
                                <?php 
                                $etats = ['en_service', 'en_panne', 'en_maintenance', 'reforme', 'stock'];
                                foreach ($etats as $et): 
                                    $selected = ($edit_equipement && $edit_equipement['etat'] === $et) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $et; ?>" <?php echo $selected; ?>><?php echo translate_state($et); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Criticité</label>
                            <select name="criticite" class="form-control">
                                <?php 
                                $criticites = ['mineur', 'majeur', 'critique'];
                                foreach ($criticites as $crit): 
                                    $selected = ($edit_equipement && $edit_equipement['criticite'] === $crit) ? 'selected' : '';
                                ?>
                                <option value="<?php echo $crit; ?>" <?php echo $selected; ?>><?php echo ucfirst($crit); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Observations</label>
                        <textarea name="observations" class="form-control" rows="3"><?php echo $edit_equipement ? htmlspecialchars($edit_equipement['observations']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Filtres -->
            <div class="card">
                <form method="GET" class="search-bar">
                    <div class="search-input">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Rechercher..." 
                            value="<?php echo htmlspecialchars($filter_search); ?>">
                    </div>
                    <select name="etat" class="form-control filter-select">
                        <option value="">Tous les états</option>
                        <?php foreach (['en_service', 'en_panne', 'en_maintenance', 'reforme', 'stock'] as $et): ?>
                        <option value="<?php echo $et; ?>" <?php echo $filter_etat === $et ? 'selected' : ''; ?>>
                            <?php echo translate_state($et); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="categorie" class="form-control filter-select">
                        <option value="">Toutes catégories</option>
                        <?php foreach (['imagerie', 'laboratoire', 'chirurgie', 'reanimation', 'diagnostic', 'sterilisation', 'autre'] as $cat): ?>
                        <option value="<?php echo $cat; ?>" <?php echo $filter_categorie === $cat ? 'selected' : ''; ?>>
                            <?php echo ucfirst($cat); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filtrer
                    </button>
                    <a href="inventaire.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Reset
                    </a>
                </form>
            </div>
            
            <!-- Liste des équipements -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i> Liste des équipements (<?php echo count($equipements); ?>)
                    </h3>
                </div>
                
                <?php if (empty($equipements)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>Aucun équipement trouvé</h3>
                        <p>Modifiez vos filtres ou ajoutez un nouvel équipement.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>N° Inventaire</th>
                                    <th>Catégorie</th>
                                    <th>Localisation</th>
                                    <th>État</th>
                                    <th>Garantie</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($equipements as $equip): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($equip['nom']); ?></strong>
                                        <br><small style="color: var(--text-secondary);"><?php echo htmlspecialchars($equip['marque'] . ' ' . $equip['modele']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($equip['numero_inventaire'] ?: '-'); ?></td>
                                    <td><span class="badge badge-primary"><?php echo ucfirst($equip['categorie']); ?></span></td>
                                    <td><?php echo htmlspecialchars($equip['localisation']); ?></td>
                                    <td><span class="badge etat-<?php echo $equip['etat']; ?>"><?php echo translate_state($equip['etat']); ?></span></td>
                                    <td>
                                        <?php 
                                        if ($equip['date_fin_garantie']) {
                                            $garantie = strtotime($equip['date_fin_garantie']);
                                            $now = time();
                                            if ($garantie < $now) {
                                                echo '<span class="badge badge-secondary">Expirée</span>';
                                            } else {
                                                echo '<span class="badge badge-success">Valide</span>';
                                            }
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="equipement_detail.php?id=<?php echo $equip['id_equipement']; ?>" class="action-btn action-btn-view" title="Voir">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if (has_role(['administrateur', 'technicien'])): ?>
                                            <a href="inventaire.php?edit=<?php echo $equip['id_equipement']; ?>" class="action-btn action-btn-edit" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if (has_role('administrateur')): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer cet équipement ?');">
                                                <input type="hidden" name="form_action" value="delete">
                                                <input type="hidden" name="id_equipement" value="<?php echo $equip['id_equipement']; ?>">
                                                <button type="submit" class="action-btn action-btn-delete" title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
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
