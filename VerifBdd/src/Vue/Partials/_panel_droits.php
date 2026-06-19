<div id="panel-droits" class="content-panel" style="display: none;">
    <h2 class="table-title"><?= htmlspecialchars($donneesDroits['titre']); ?></h2>
    
    <div class="search-container">
        <input type="text" 
               id="search-droits" 
               onkeyup="filtrerDroits()" 
               placeholder="Rechercher un utilisateur, un schéma ou une table..."
               class="search-input">
    </div>

    <div class="table-card">
        <?php if (empty($donneesDroits['liste'])): ?>
            <div class="droits-empty-msg">Aucune donnée de droits récupérée.</div>
        <?php else: ?>
            
            <?php 
            $estOracle = (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] === 'oracle'); 
            ?>

            <?php if ($donneesDroits['statut'] === 'admin'): ?>
                <div class="admin-helper-text">
                    <small><i>Cliquez sur un utilisateur pour voir le détail des accès<?= $estOracle ? ' (via le bouton Détails)' : '' ?>.</i></small>
                </div>

                <table class="table-accordion">
                    <thead>
                        <tr>
                            <th class="col-icon"></th> 
                            <th class="col-user">Utilisateur</th>
                            <?php if (isset($donneesDroits['liste'][0]['hote'])): ?>
                                <th class="col-host">Hôte (Connexion)</th>
                            <?php endif; ?>
                            <th class="col-privilege">Niveau de Privilège / Action</th>
                        </tr>
                    </thead>
                    <tbody id="table-droits-body">
                        <?php foreach ($donneesDroits['liste'] as $index => $user): ?>
                            
                            <tr class="accordion-row" <?= !$estOracle ? "onclick=\"toggleUserRow('user-detail-{$index}', 'arrow-{$index}')\"" : "style=\"cursor: default;\"" ?>>
                                <td class="accordion-icon-cell">
                                    <?php if (!$estOracle): ?>
                                        <span id="arrow-<?= $index ?>" class="accordion-arrow">▶</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cell-name"><b><?= htmlspecialchars($user['utilisateur'] ?? 'Inconnu') ?></b></td>
                                <?php if (isset($user['hote'])): ?><td><?= htmlspecialchars($user['hote']) ?></td><?php endif; ?>
                                <td>
                                    <?php if ($user['est_super']): ?>
                                        <span class="badge-admin">ADMINISTRATEUR</span>
                                    <?php else: ?>
                                        <span class="type-pill">Standard</span>
                                    <?php endif; ?>
                                    
                                    <button class="btn-eye-details" onclick="ouvrirPanneauDetails(<?= htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8') ?>)">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        Détails
                                    </button>
                                </td>
                            </tr>

                            <?php if (!$estOracle): ?>
                                <tr id="user-detail-<?= $index ?>" class="accordion-detail-row" style="display: none;">
                                    <td colspan="<?= isset($user['hote']) ? '4' : '3' ?>" class="accordion-detail-cell">
                                        <?php if ($user['est_super']): ?>
                                            <div class="admin-global-notice">
                                                <p class="admin-global-text"> Cet utilisateur possède des privilèges globaux (SuperUser).</p>
                                            </div>
                                        <?php elseif (empty($user['details'])): ?>
                                            <p class="detail-empty-text">Aucune table spécifique assignée à cet utilisateur.</p>
                                        <?php else: ?>
                                            <div class="detail-table-container">
                                                <table class="detail-inner-table">
                                                    <thead>
                                                        <tr class="detail-header-row">
                                                            <th class="col-schema">Schéma / Base</th>
                                                            <th class="col-table">Table</th>
                                                            <th class="col-details">Privilèges (Détails Audit)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($user['details'] as $droit): $categories = $droit['categories_droits'] ?? []; ?>
                                                            <?php 
                                                            $totalPossedes = 0; $totalPossibles = 0;
                                                            foreach ($categories as $data) { $totalPossedes += $data['possedes_count']; $totalPossibles += $data['total']; }
                                                            ?>
                                                            <tr class="detail-inner-row">
                                                                <td class="detail-cell-schema"><?= htmlspecialchars($droit['table_schema']) ?></td>
                                                                <td class="detail-cell-table"><?= htmlspecialchars($droit['table_name']) ?></td>
                                                                <td class="detail-cell-privileges">
                                                                    <div class="master-privilege-wrapper">
                                                                        <div class="master-toggle" onclick="toggleMasterBadges(this)">
                                                                            <span class="master-title">Détails des accès</span>
                                                                            <div>
                                                                                <span class="cat-score"><?= $totalPossedes ?> / <?= $totalPossibles ?></span>
                                                                                <span class="cat-arrow">▼</span>
                                                                            </div>
                                                                        </div>
                                                                        <div class="master-badges-container" style="display: none;">
                                                                            <?php foreach ($categories as $titre => $data): ?>
                                                                                <div class="sub-category-header">
                                                                                    <?= htmlspecialchars($titre) ?> [<?= $data['possedes_count'] ?>/<?= $data['total'] ?>]
                                                                                </div>
                                                                                <div class="sub-category-badges">
                                                                                    <?php if ($data['possedes_count'] > 0): ?>
                                                                                        <?php foreach ($data['possedes_liste'] as $priv): ?>
                                                                                            <span class="badge-acquis"><?= htmlspecialchars($priv) ?></span>
                                                                                        <?php endforeach; ?>
                                                                                        <?php foreach ($data['manquants_liste'] as $priv): ?>
                                                                                            <span class="badge-manquant"><?= htmlspecialchars($priv) ?></span>
                                                                                        <?php endforeach; ?>
                                                                                    <?php else: ?>
                                                                                        <span class="empty-category-text">Aucun droit</span>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            <?php endforeach; ?>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?> <?php endforeach; ?>
                    </tbody>
                </table>          
            
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th class="col-schema">Schéma / Base</th>
                            <th class="col-table">Nom de la Table</th>
                            <th class="col-details">Privilèges accordés</th>
                        </tr>
                    </thead>
                    <tbody id="table-droits-body">
                        <?php foreach ($donneesDroits['liste'] as $droit): $categories = $droit['categories_droits'] ?? []; ?>
                            <?php 
                            $totalPossedes = 0; $totalPossibles = 0;
                            foreach ($categories as $data) { $totalPossedes += $data['possedes_count']; $totalPossibles += $data['total']; }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($droit['table_schema']); ?></td>
                                <td class="cell-name"><?= htmlspecialchars($droit['table_name']); ?></td>
                                <td>
                                    <div class="master-privilege-wrapper">
                                        <div class="master-toggle" onclick="toggleMasterBadges(this)">
                                            <span class="master-title">Droits actifs</span>
                                            <div>
                                                <span class="cat-score">
                                                    <?php if ($estOracle): ?>
                                                        <?= $totalPossedes ?> Rôle(s)
                                                    <?php else: ?>
                                                        <?= $totalPossedes ?> / <?= $totalPossibles ?>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="cat-arrow">▼</span>
                                            </div>
                                        </div>
                                        
                                        <div class="master-badges-container" style="display: none;">
                                            <?php $auMoinsUnDroit = false; ?>
                                            <?php foreach ($categories as $titre => $data): ?>
                                                <?php if ($data['possedes_count'] > 0): ?>
                                                    <?php $auMoinsUnDroit = true; ?>
                                                    <div class="sub-category-header"><?= htmlspecialchars($titre) ?></div>
                                                    <div class="sub-category-badges">
                                                        <?php foreach ($data['possedes_liste'] as $priv): ?>
                                                            <span class="badge-acquis"><?= htmlspecialchars($priv) ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>

                                            <?php if (!$auMoinsUnDroit): ?>
                                                <span class="empty-category-text">Aucun privilège accordé sur cet objet.</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
        <?php endif; ?>
        
    </div>
</div>

<?php 
// Inclusion du tiroir latéral uniquement pour Oracle
if (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] === 'oracle') {
    require __DIR__ . '/_offcanvas_details.php';
}
?>