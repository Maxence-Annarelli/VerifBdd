<div id="panel-oracle-sql" class="content-panel" style="display: none;" data-force-open="<?= isset($_POST['filtrer_sql']) ? 'true' : 'false' ?>">
    <h2 class="table-title">Top 20 des requêtes les plus lourdes</h2>
    
    <form method="POST" action="index.php?action=accueil" id="sql-filter-form" class="sql-filter-form">
        
        <input type="hidden" name="filtrer_sql" value="1">

        <div class="sql-filter-group">
            <label for="filtre_schema_sql">Cibler un Schéma précis :</label>
            <select name="filtre_schema_sql" id="filtre_schema_sql" class="custom-select ajax-trigger">
                <option value="TOUS" <?= ($filtresActifsSql['schema'] === 'TOUS') ? 'selected' : '' ?>>-- TOUS LES SCHÉMAS --</option>
                <?php foreach ($schemasAccessibles as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= ($filtresActifsSql['schema'] === $s) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="sql-checkbox-group">
            <input type="checkbox" id="exclure_systeme" name="exclure_systeme" value="1" class="ajax-trigger" <?= $filtresActifsSql['exclure_systeme'] ? 'checked' : '' ?>>
            <label for="exclure_systeme">Masquer les requêtes internes d'Oracle (SYS, SYSTEM...)</label>
        </div>

        <noscript>
            <button type="submit" class="btn-submit">Appliquer les filtres</button>
        </noscript>
    </form>

    <div class="admin-helper-text" style="margin-bottom: 20px;">
        <small><i>Ces requêtes sont actuellement en mémoire vive (RAM) sur le serveur. Elles sont triées par temps d'exécution total décroissant.</i></small>
    </div>

    <div class="table-card" id="conteneur-tableau-ajax">
        <?php include __DIR__ . '/_tableau_sql_only.php'; ?>
    </div>
</div>