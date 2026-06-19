<div id="panel-recap" class="content-panel" style="display: block;">
    <h2 class="table-title">Résumé global de l'analyse</h2>
    
    <div class="recap-grid">
        <div class="recap-card">
            <span class="recap-val"><?= $bilanGlobal['total']; ?></span>
            <span class="recap-lab">Tables analysées</span>
        </div>
        <div class="recap-card ok">
            <span class="recap-val"><?= $bilanGlobal['ok']; ?></span>
            <span class="recap-lab">Conformes</span>
        </div>
        <div class="recap-card warning">
            <span class="recap-val"><?= $bilanGlobal['warn']; ?></span>
            <span class="recap-lab">Alertes</span>
        </div>
        <div class="recap-card error">
            <span class="recap-val"><?= $bilanGlobal['err']; ?></span>
            <span class="recap-lab">Erreurs</span>
        </div>
    </div>

    <?php include __DIR__ . '/_panel_health.php'; ?>

    <?php include __DIR__ . '/_panel_stats.php'; ?>

</div>