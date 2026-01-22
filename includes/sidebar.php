<?php
/**
 * GMAO - Sidebar Component
 */
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-heartbeat"></i> GMAO</h2>
    </div>
    
    <ul class="sidebar-menu">
        <li class="menu-section">Navigation</li>
        <li>
            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i> Tableau de bord
            </a>
        </li>
        
        <li class="menu-section">Gestion</li>
        <li>
            <a href="inventaire.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'inventaire.php' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i> Inventaire
            </a>
        </li>
        <li>
            <a href="demande_intervention.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'demande_intervention.php' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-list"></i> Interventions
            </a>
        </li>
        <li>
            <a href="historique.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'historique.php' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Historique
            </a>
        </li>
        
        <?php if (has_role(['administrateur', 'technicien'])): ?>
        <li class="menu-section">Documents</li>
        <li>
            <a href="pv_reception.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pv_reception.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-check"></i> PV Réception
            </a>
        </li>
        <li>
            <a href="rapport_intervention.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'rapport_intervention.php' ? 'active' : ''; ?>">
                <i class="fas fa-file-medical"></i> Rapport
            </a>
        </li>
        <?php endif; ?>
        
        <li class="menu-section">Compte</li>
        <li>
            <a href="profil.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profil.php' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> Mon profil
            </a>
        </li>
        <li>
            <a href="logout.php" style="color: rgba(239, 68, 68, 0.8);">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </li>
    </ul>
    
    <!-- User Card -->
    <div style="position: absolute; bottom: 0; left: 0; right: 0; padding: 16px; background: rgba(0,0,0,0.2);">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div style="width: 40px; height: 40px; background: var(--primary); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem;">
                <?php echo strtoupper(substr($_SESSION['user_prenom'], 0, 1) . substr($_SESSION['user_nom'], 0, 1)); ?>
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="font-weight: 500; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?>
                </div>
                <div style="font-size: 0.75rem; color: rgba(255,255,255,0.5);">
                    <?php echo translate_role($_SESSION['user_role']); ?>
                </div>
            </div>
        </div>
    </div>
</aside>
