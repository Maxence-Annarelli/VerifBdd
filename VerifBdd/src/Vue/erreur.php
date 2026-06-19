<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oups ! Une erreur est survenue</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
</head>
<body class="error-layout">
    
    <div class="error-container">
        <div class="error-card">
            
            <div class="error-icon-wrapper">
                <svg class="error-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            
            <h1 class="error-title">Mince, un problème est survenu !</h1>
            
            <p class="error-subtitle">
                Nous n'avons pas pu établir la connexion à la base de données ou la page demandée est introuvable.
            </p>

            <?php if (!empty($erreur_message)): ?>
            <div class="error-tech-box">
                <span class="tech-box-title">Détail technique :</span>
                <code><?php echo htmlspecialchars($erreur_message); ?></code>
            </div>
            <?php endif; ?>

            <div class="error-actions">
                <a href="index.php?logout=1" class="btn-primary-error">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    Retour à l'accueil
                </a>
            </div>
            
        </div>
    </div>

</body>
</html>