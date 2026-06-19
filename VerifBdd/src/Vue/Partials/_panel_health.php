<div class="health-card">
    <div class="health-chart-container">
        <div class="health-chart-wrapper">
            <canvas id="healthChart"></canvas>
        </div>
        <div class="health-score-info">
            <span class="health-score-val"><?= $bilanGlobal['score'] ?>%</span>
            <span class="health-score-label">Conformité Globale</span>
        </div>
    </div>
</div>

<script>window.HEALTH_SCORE = <?= $bilanGlobal['score'] ?>;</script>