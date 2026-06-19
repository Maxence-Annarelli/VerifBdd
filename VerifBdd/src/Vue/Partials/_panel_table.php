<div id="panel-<?php echo $idCSS; ?>" class="content-panel" style="display: none;">
    <h2 class="table-title"><?php echo htmlspecialchars($nomTable); ?></h2>

    <div class="alerts-stack">
        <?php foreach ($donneesTable['erreurs'] as $cleErreur): 
            if (isset($messagesDetailles[$cleErreur])): 
                $m = $messagesDetailles[$cleErreur]; 
        ?>
            <div class="alert-banner <?php echo $m['classe']; ?>">
                <strong><?php echo $cleErreur; ?></strong> - <?php echo $m['txt']; ?>
            </div>
        <?php endif; endforeach; ?>
    </div>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th style="width: 25%;">Nom Colonne</th>
                    <th style="width: 20%;">Type</th>
                    <th style="width: 15%;">Nullable</th>
                    <th style="width: 30%;">Valeur par défaut</th>
                    <th style="width: 10%;">Clé</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donneesTable['colonnes'] as $col): ?>
                    <tr>
                        <td class="cell-name">
						
						<?php echo htmlspecialchars($col['column_name']); ?>
						
						<?php if (($col['statut_nom'] ?? '') === 'Erreur'): ?>
						<span class="badge-nomenclature error">- ERREUR</span>
						
						<?php elseif (($col['statut_nom'] ?? '') === 'Avertissement'): ?>
						
						<span class="badge-nomenclature warning">- ALERTE</span>
						
						<?php endif; ?>

				<?php if (!empty($col['erreur_casse'])): ?>
						<span class="badge-nomenclature error">- CASSE</span>
				<?php endif; ?>
						</td>
                        <td><span class="type-pill"><?php echo htmlspecialchars($col['data_type']); ?></span></td>
                        <td class="cell-null"><?php echo ($col['is_nullable'] === 'YES') ? 'NULL' : '<b>NOT NULL</b>'; ?></td>
                        <td class="cell-code">
							<div>
								<?php 
								if (!empty($col['is_auto_inc'])) {
									echo '<span >AUTO_INCREMENT</span>';
								} 
								else {
									$valeurDefaut = trim($col['column_default'] ?? '');
									echo $valeurDefaut === '' ? '-' : htmlspecialchars($valeurDefaut);
								}
								?>
							</div>
						</td>
                        <td><?php echo (($col['est_pk'] ?? '') === 'OUI') ? '<span class="pk-pill">PK</span>' : '-'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>