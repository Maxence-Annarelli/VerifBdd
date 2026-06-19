<?php if (empty($topSqlOracle)): ?>
    <div class="droits-empty-msg">Aucune requête trouvée avec ces filtres, ou vous n'avez pas les droits DBA.</div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th style="width: 45%;">Requête SQL</th>
                <th style="text-align: center;">Schéma</th>
                <th style="text-align: center;">Exécutions</th>
                <th style="text-align: right;">Temps Total</th>
                <th style="text-align: right;">Temps Moyen</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topSqlOracle as $index => $sql): ?>
                <tr>
                    <td>
                        <div style="position: relative;">
                            <div class="sql-code-block" id="sql-text-<?= $index ?>"><code><?= htmlspecialchars($sql['requete_sql']) ?></code></div>
                        </div>
                    </td>
                    <td style="text-align: center; font-weight: 500; color: #475569;">
                        <code><?= htmlspecialchars($sql['schema_cible']) ?></code>
                    </td>
                    <td style="text-align: center;">
                        <span class="badge-acquis"><?= number_format($sql['nb_executions'], 0, ',', ' ') ?></span>
                    </td>
                    <td style="text-align: right; font-weight: bold; color: #ef4444;">
                        <?= $sql['temps_total_sec'] ?> s
                    </td>
                    <td style="text-align: right; color: #f59e0b;">
                        <?= $sql['temps_moyen_sec'] ?> s/ex
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>