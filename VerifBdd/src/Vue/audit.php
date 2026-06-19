<?php
/**
 * VUE : audit.php
 * Rôle : Chef d'orchestre du Dashboard.
 * Utilise les partials : _sidebar.php, _panel_recap.php, _panel_table.php
 */
use App\VerifBdd\Config\UiConfig;

// Récupération de la configuration visuelle centralisée
$classesNiveaux    = UiConfig::getClassesNiveaux();
$messagesDetailles = UiConfig::getMessagesDetailles();
$miniBadges = UiConfig::getMiniBadges();
$panneauActifDefaut = isset($_POST['filtrer_sql']) ? 'oracle-sql' : 'recap';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <title>Analyse PostgreSQL — Conseil Départemental</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>


<div class="layout-dashboard">
    <?php include __DIR__ . '/Partials/_sidebar.php'; ?>

    <main class="main-content">
        <header class="top-header">
            <h1 class="page-title">
                Rapport d'Analyse
                <?php 
                    $bd = $_SESSION['bd'] ?? 'Inconnue'; 
                    $schemaName = $_SESSION['schema'] ?? 'public';
                ?>
                <span class="page-subtitle">
					(Base : <?= htmlspecialchars($bd) ?>)
				</span>
			<?php if (!empty($resultats)): ?>
				<div class="schema-switcher">
                    <label for="nouveau_schema" class="schema-switcher-label">Schéma :</label>
                    <form action="index.php" method="GET" id="form-schema-switcher" style="display: inline-block;">
                        <input type="hidden" name="action" value="changerSchema">
                        
                        <select name="nouveau_schema" id="nouveau_schema" class="schema-select">
                            <?php foreach ($schemasAccessibles as $s): ?>
                                <option value="<?php echo htmlspecialchars($s); ?>" 
                                    <?php echo ($s === $_SESSION['schema']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
			<?php endif; ?>
            </h1>
			<button id="btnExportPDF" class="btn-export">
			<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
			<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
			<polyline points="7 10 12 15 17 10"></polyline>
			<line x1="12" y1="15" x2="12" y2="3"></line>
			</svg>
		Exporter en PDF
	</button>
        </header>

        <div class="panels-stack">
            
            <?php if(empty($resultats)): ?>
                <?php include __DIR__ . '/Partials/_panel_schema_error.php'; ?>
            <?php else: ?>
                <?php include __DIR__ . '/Partials/_panel_recap.php'; ?>
                <?php include __DIR__ . '/Partials/_panel_droits.php'; ?>
                
                <?php if (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] === 'oracle' && isset($donneesDroits['statut']) && $donneesDroits['statut'] === 'admin'): ?>
                    <?php include __DIR__ . '/Partials/_panel_sql.php'; ?>
                <?php endif; ?>
                <?php foreach ($resultats as $nomTable => $donneesTable): ?>
                    <?php 
                       $idCSS = htmlspecialchars(str_replace(' ', '_', $nomTable));
                       include __DIR__ . '/Partials/_panel_table.php'; 
                    ?>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </main>
</div>
<script src="/sibdd/VerifBdd/web/Assets/dashboard.js"></script>
<script src="/sibdd/VerifBdd/web/Assets/stats_chart.js"></script>
</body>
</html>