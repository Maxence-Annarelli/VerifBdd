<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accès Sécurisé - DSIANT</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    
    <div class="form-container" style="max-width: 400px;"> 
        
        <div class="form-header">
            <h1>Accès DSIANT</h1>
            <p>Authentification requise pour l'outil d'audit</p>
        </div>
        
        <?php if (!empty($erreur_app_login)): ?>
            <div class="error-banner">
                <strong>Accès refusé :</strong><br>
                <span class="error-banner-text">
                    <?php echo htmlspecialchars($erreur_app_login); ?>
                </span>
            </div>
        <?php endif; ?>

        <form action="index.php?action=traiterLoginApp" method="POST" class="db-form">
            <div class="form-row" style="margin-bottom: 15px;">
                <div class="form-group">
                    <label for="username">Identifiant Agent*</label>
                    <input type="text" id="username" name="username" required placeholder="ex: admin">
                </div>
            </div>
            
            <div class="form-row" style="margin-bottom: 25px;">
                <div class="form-group">
                    <label for="password">Mot de passe*</label>
                    <input type="password" id="password" name="password" required>
                </div>
            </div>
            
            <button type="submit" class="btn-submit">Se connecter à l'outil</button>
        </form>

    </div>

</body>
</html>