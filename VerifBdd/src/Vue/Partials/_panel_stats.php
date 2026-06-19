<?php
/**
 * VUE PARTIAL : _panel_stats.php
 * Reçoit la variable $statsChart du contrôleur.
 */
$canvasHeight = max(160, count($statsChart['labels']) * 52 + 40);
?>

<section class="stats-panel" aria-label="Distribution des anomalies">
    <div class="stats-panel-header">
        <div class="stats-title-group">
            <h2 class="stats-panel-title">Distribution des anomalies</h2>
            <?php if ($statsChart['total'] > 0): ?>
                <span class="stats-total-badge">
                    <?= $statsChart['total'] ?> occurrence<?= $statsChart['total'] > 1 ? 's' : '' ?> détectée<?= $statsChart['total'] > 1 ? 's' : '' ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($statsChart['total'] > 0): ?>
        <div class="stats-filter-group">
            <button class="stats-filter-btn stats-filter-btn--active" data-filter="all">Toutes les anomalies</button>
            <button class="stats-filter-btn" data-filter="n2">
                Critiques (N2)
                <?php if ($statsChart['critiques'] > 0): ?>
                    <span class="stats-filter-count"><?= $statsChart['critiques'] ?></span>
                <?php endif; ?>
            </button>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($statsChart['total'] === 0): ?>
        <div class="stats-empty-state">
            <span class="stats-empty-icon">✓</span>
            <p class="stats-empty-text">Aucune anomalie détectée — la base est conforme.</p>
        </div>
    <?php else: ?>
        <div class="stats-chart-wrapper">
            <canvas id="anomaliesChart" class="stats-canvas" height="<?= $canvasHeight ?>"></canvas>
        </div>
        <div class="stats-legend">
            <span class="stats-legend-item stats-legend-item--n2"><span class="stats-legend-dot"></span> Critique</span>
            <span class="stats-legend-item stats-legend-item--n1"><span class="stats-legend-dot"></span> Alerte</span>
        </div>
    <?php endif; ?>
</section>

<script>
window.STATS_DATA = {
    labels : <?= json_encode($statsChart['labels'], JSON_UNESCAPED_UNICODE) ?>,
    n2     : <?= json_encode($statsChart['n2']) ?>,
    n1     : <?= json_encode($statsChart['n1']) ?>
};
</script>