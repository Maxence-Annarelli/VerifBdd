<aside class="sidebar" id="mainSidebar">
    <div class="sidebar-top">
        <div class="sidebar-header">
            <div class="brand-info">
                <h2 class="brand-title">Analyse BD</h2>
                <span class="brand-subtitle">Conseil Départemental</span>
            </div>
            
            <button class="btn-toggle-sidebar" id="toggleSidebar" aria-label="Réduire le menu">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="sidebar-menu-titre">Vue d'ensemble</div>
        <nav class="sidebar-nav-recap">
            <button class="nav-item <?= ($panneauActifDefaut === 'recap') ? 'active' : '' ?>" onclick="switchTable('recap', this)">
                <span class="dot statut-summary"></span>
                <span class="nav-nom">Récapitulatif</span>
            </button>
            <button class="nav-item" onclick="switchTable('droits', this)">
                <span class="dot" style="background-color: #8b5cf6;"></span>
                <span class="nav-nom">Gestion des droits</span>
            </button>
            
            <?php if (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] === 'oracle' && isset($donneesDroits['statut']) && $donneesDroits['statut'] === 'admin'): ?>
            <button class="nav-item <?= ($panneauActifDefaut === 'oracle-sql') ? 'active' : '' ?>" onclick="switchTable('oracle-sql', this)">
                <span class="dot" style="background-color: #4EDEDE;"></span>
                <span class="nav-nom">Analyse des Requêtes</span>
            </button>
            <?php endif; ?>
        </nav>

        <div class="sidebar-menu-titre">Détails des Tables</div>
        <div class="sidebar-search">
            <input type="text" id="rechercheTable" placeholder="Rechercher une table...">
        </div>

        <nav class="sidebar-nav" id="listeTablesSidebar">
            <div id="noResultsMessage">Aucune table ne correspond <br> à votre recherche</div>
            <?php foreach ($resultats as $nomTable => $donnees):
                $idCSS = htmlspecialchars(str_replace(' ', '_', $nomTable));
                $classeStatut = $classesNiveaux[$donnees['niveau_alerte'] ?? 0];
            ?>
                <button class="nav-item nav-table-item" data-nom="<?= strtolower(htmlspecialchars($nomTable)) ?>" onclick="switchTable('<?= $idCSS ?>', this)">
                    <span class="dot <?= $classeStatut ?>"></span>
                    <span class="nav-nom"><?= htmlspecialchars($nomTable) ?></span>
                </button>
            <?php endforeach; ?>
        </nav>
    </div>
    
    <?php if (isset($donneesDroits['statut']) && $donneesDroits['statut'] === 'admin'): ?>
        
        <?php if (isset($etatLogMariadb) && $etatLogMariadb): ?>
            <div class="sidebar-admin-zone">
                <h3 class="sidebar-admin-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 15V3m0 12l-4-4m4 4l4-4M2 17l.621 2.485A2 2 0 0 0 4.561 21h14.878a2 2 0 0 0 1.94-1.515L22 17"></path>
                    </svg>
                    Logs MariaDB/MySQL
                </h3>
                <form action="index.php?action=telechargerLogBdd" method="POST" class="sidebar-admin-form">
                    <button type="submit" class="sidebar-admin-btn">
                        Exporter les logs
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($logsPostgre)): ?>
            <div class="sidebar-admin-zone">
                <h3 class="sidebar-admin-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 15V3m0 12l-4-4m4 4l4-4M2 17l.621 2.485A2 2 0 0 0 4.561 21h14.878a2 2 0 0 0 1.94-1.515L22 17"></path>
                    </svg>
                    Logs PostgreSQL
                </h3>
                <form action="index.php?action=telechargerLogBdd" method="POST" class="sidebar-admin-form">
                    <select name="log_file" class="sidebar-admin-select">
                        <?php foreach ($logsPostgre as $log) : ?>
                            <option value="<?= htmlspecialchars($log['name']) ?>"><?= htmlspecialchars($log['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="sidebar-admin-btn">Télécharger</button>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if (isset($etatLogOracle) && $etatLogOracle): ?>
            <div class="sidebar-admin-zone">
                <h3 class="sidebar-admin-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 15V3m0 12l-4-4m4 4l4-4M2 17l.621 2.485A2 2 0 0 0 4.561 21h14.878a2 2 0 0 0 1.94-1.515L22 17"></path>
                    </svg>
                    Logs Oracle
                </h3>
                <form action="index.php?action=telechargerLogBdd" method="POST" class="sidebar-admin-form">
                    <input type="hidden" name="log_file" value="alert_oracle.log">
                    <button type="submit" class="sidebar-admin-btn">
                        Exporter les logs
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($logsAppli)): ?>
            <div class="sidebar-admin-zone">
                <h3 class="sidebar-admin-title">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 15V3m0 12l-4-4m4 4l4-4M2 17l.621 2.485A2 2 0 0 0 4.561 21h14.878a2 2 0 0 0 1.94-1.515L22 17"></path>
                    </svg>
                    Logs de l'Application
                </h3>
                <form action="index.php?action=telechargerLog" method="POST" class="sidebar-admin-form">
                    <select name="log_file" class="sidebar-admin-select">
                        <?php foreach ($logsAppli as $log) : ?>
                            <option value="<?= htmlspecialchars($log['name']) ?>"><?= htmlspecialchars($log['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="sidebar-admin-btn">Télécharger</button>
                </form>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <a href="index.php?logout=1" class="btn-logout">
        <svg class="logout-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span class="logout-text">Se déconnecter</span>
    </a>
</aside>