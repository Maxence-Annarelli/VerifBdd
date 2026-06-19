<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion à la Base de Données</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="form-container">
    <div id="loader-analyse" class="loader-overlay" style="display: none;">
        <div class="spinner"></div>
        <p>Analyse du schéma en cours...</p>
        <span class="loader-subtext">Cela peut prendre quelques instants selon la taille de la base.</span>
    </div>
        <div class="form-header">
            <h1>Analyse de Base de Données</h1>
            <p>Veuillez saisir vos identifiants de connexion</p>
        </div>
			<?php if (!empty($erreur_message)): ?>
            <div class="error-banner">
                <strong>Erreur de connexion :</strong><br>
                <span class="error-banner-text">
                    <?php echo htmlspecialchars($erreur_message); ?>
                </span>
            </div>
        <?php endif; ?>
        <form action="index.php" method="POST" class="db-form">
            <div class="form-row">
                <div class="form-group host-col">
                    <label for="hote">Hôte du serveur*</label>
                    <input type="text" id="hote" name="hote" 
                    value="<?php echo htmlspecialchars($_SESSION['hote'] ?? ''); ?>" required>
                </div>
                <div class="form-group port-col">
                    <label for="port">Port*</label>
                    <input type="number" id="port" name="port" 
                           value="<?php echo htmlspecialchars($_SESSION['port'] ?? '5432'); ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="bd">Nom de la base*</label>
                    <input type="text" id="bd" name="bd" 
                           value="<?php echo htmlspecialchars($_SESSION['bd'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="schema">Schéma</label>
                    <input type="text" id="schema" name="schema" placeholder="Valeur par défaut : public" 
                           value="<?php echo htmlspecialchars($_SESSION['schema'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="login">Utilisateur*</label>
                    <input type="text" id="login" name="login" 
                           value="<?php echo htmlspecialchars($_SESSION['login'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="mdp">Mot de passe*</label>
                    <input type="password" id="mdp" name="mdp" 
                           value="<?php echo htmlspecialchars($_SESSION['mdp'] ?? ''); ?>" required>
                </div>
            </div>
			
			<div class="form-row">
                <div class="form-group">
                    <label for="type_bdd">Moteur de Base de Données*</label>
                    <select id="type_bdd" name="type_bdd" required>
                        <option value="pgsql" <?php echo (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] == 'pgsql') ? 'selected' : ''; ?>>PostgreSQL</option>
                        <option value="mariadb" <?php echo (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] == 'mariadb') ? 'selected' : ''; ?>>MariaDB/MySQL</option>
                        <option value="oracle" <?php echo (isset($_SESSION['type_bdd']) && $_SESSION['type_bdd'] == 'oracle') ? 'selected' : ''; ?>>Oracle</option>
                    </select>
                </div>
                </div>
            
            <button type="submit" class="btn-submit">Lancer l'analyse</button>
        </form>
		
	<div style="text-align: center; margin-top: 15px;">
		<a href="index.php?action=logoutApp" style="color: #ef4444; text-decoration: none; font-size: 0.9rem;">
			← Quitter l'application
		</a>
	</div>

    </div>
<script src="Assets/dashboard.js"></script>
</body>
</html>