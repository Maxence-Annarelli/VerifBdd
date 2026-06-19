<?php

// 1. Configuration et Démarrage
// Sécurise la session : limite la portée des cookies au domaine et interdit l'accès via JavaScript (atténuation des failles XSS)
session_set_cookie_params([
    'lifetime' => 3600,
    'path'     => '/',
    'httponly' => true,   
    'samesite' => 'Lax'  
]);
session_start();

// Affichage des erreurs (utile en développement/test, A DESACTIVER EN PROD)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Autoloader PSR-4
// Charge dynamiquement les fichiers de classes à partir de leurs espaces de noms (namespaces) selon la norme PSR-4
require_once __DIR__ . '/../src/Lib/Psr4AutoloaderClass.php';
use App\VerifBdd\Lib\Psr4AutoloaderClass;
use App\VerifBdd\Controleur\ControleurAudit;
use App\VerifBdd\Utils\Logger;
use App\VerifBdd\Controleur\ControleurExport;

$chargeurDeClasse = new Psr4AutoloaderClass();
$chargeurDeClasse->register();
$chargeurDeClasse->addNamespace('App\VerifBdd', __DIR__ . '/../src');

// 3. Définition de l'action courante
// Analyse les requêtes HTTP (GET/POST) pour déterminer l'action métier à exécuter par le routeur
$action = $_GET['action'] ?? 'accueil';

if (isset($_GET['logout'])) {
    $action = 'logout';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    $action = 'login';
}

// ------------------------------------------------------------------
// NOUVEAU VERROU DE SÉCURITÉ DE L'APPLICATION
// Intercepte tout visiteur non authentifié sur l'application Web
// ------------------------------------------------------------------
if (!isset($_SESSION['app_connecte']) && $action !== 'traiterLoginApp') {
    $action = 'afficherLoginApp';
}

/**
 * ROUTEUR PRINCIPAL (Switch Case)
 * * Agit comme le contrôleur frontal de l'architecture MVC.
 * Analyse le jeton d'action actif et délègue l'exécution des requêtes vers les contrôleurs 
 * spécialisés (ControleurAudit, ControleurExport) ou charge les interfaces de vues adéquates.
 */
switch ($action) {

    /**
     * Affiche la mire de connexion globale de l'application.
     */
    case 'afficherLoginApp':
        require __DIR__ . '/../src/Vue/app_login.php';
        exit;

    /**
     * Traite les identifiants de l'application (codés en dur pour la démonstration).
     */
    case 'traiterLoginApp':
        $user = $_POST['username'] ?? '';
        $pass = $_POST['password'] ?? '';
        
        // Identifiants factices pour la soutenance
        if ($user === 'admin' && $pass === 'Soutenance2026') {
            $_SESSION['app_connecte'] = true;
            Logger::ecrireLog('INFO', "Authentification réussie sur l'interface applicative", 'index.php');
            header('Location: index.php');
        } else {
            $erreur_app_login = "Identifiants invalides ou accès non autorisé.";
            Logger::ecrireLog('AVERTISSEMENT', "Échec d'authentification applicative (User: $user)", 'index.php');
            require __DIR__ . '/../src/Vue/app_login.php';
        }
        exit;

    /**
     * Détruit les identifiants de la base de données tout en conservant l'accès à l'application.
     */
    case 'logout':
        $utilisateur = $_SESSION['login'] ?? 'Anonyme';
        Logger::ecrireLog('INFO', "Déconnexion de la base de données ($utilisateur)", 'index.php');    
        
        // 1. On mémorise l'état de connexion à l'application "Soutenance"
        $app_connecte = $_SESSION['app_connecte'] ?? false;
        
        // 2. On vide toutes les variables (hote, port, login, mdp, etc.)
        session_unset();
        
        // 3. On réinjecte uniquement le passe-droit de l'application
        if ($app_connecte) {
            $_SESSION['app_connecte'] = true;
        }
        
        // Redirection vers le formulaire de la base de données
        header('Location: index.php');
        exit;
		
	/**
     * Détruit totalement la session, y compris le passe-droit de l'application.
     */
    case 'logoutApp':
        Logger::ecrireLog('INFO', "Déconnexion totale de l'application web", 'index.php');    
        session_destroy(); 
        header('Location: index.php');
        exit;

    /**
     * Initialise les variables de session à partir des données POST et configure le schéma par défaut selon le SGBD.
     */
    case 'login':
        $_SESSION['hote'] = $_POST['hote'] ?? '';
        $_SESSION['port'] = $_POST['port'] ?? '';
        $_SESSION['bd'] = $_POST['bd'] ?? '';
        $_SESSION['login'] = $_POST['login'] ?? '';
        $_SESSION['mdp'] = $_POST['mdp'] ?? '';
        $_SESSION['type_bdd'] = $_POST['type_bdd'] ?? 'pgsql';
        
        if ($_SESSION['type_bdd'] === 'oracle') {
            $_SESSION['schema'] = strtoupper($_SESSION['login']);
            
        } 
        elseif ($_SESSION['type_bdd'] === 'mariadb') {
            $_SESSION['schema'] = $_SESSION['bd'];
            
        } 
        else {
            $_SESSION['schema'] = !empty($_POST['schema']) ? $_POST['schema'] : 'public';
        }

        Logger::ecrireLog('INFO', "Tentative de connexion à la base par " . $_SESSION['login'], 'index.php');
        header('Location: index.php');
        exit;

    /**
     * Met à jour dynamiquement le schéma cible dans la session courante pour modifier le périmètre de l'audit.
     */
    case 'changerSchema':
        if (!empty($_GET['nouveau_schema'])) {
            $_SESSION['schema'] = $_GET['nouveau_schema'];
            Logger::ecrireLog('INFO', "Changement de schéma vers : " . $_SESSION['schema'], 'index.php');
        }
        header('Location: index.php');
        exit;

    /**
     * Délègue au contrôleur d'export le téléchargement sécurisé des fichiers de logs applicatifs locaux.
     */
    case 'telechargerLog':
        ControleurExport::telechargerLog();
        exit;

    /**
     * Délègue au contrôleur d'export la génération et le téléchargement des logs internes du SGBD.
     */
    case 'telechargerLogBdd':
        ControleurExport::telechargerLogBdd();
        exit;

    /**
     * Traite les requêtes asynchrones JavaScript (AJAX Fetch) pour rafraîchir le panneau des requêtes lourdes.
     */
    case 'ajaxSql':
        ControleurAudit::rafraichirTableauSqlAjax();
        break;
        
    /**
     * Point d'entrée par défaut. Oriente l'utilisateur vers le tableau de bord d'audit complet ou le formulaire d'accès.
     */
    case 'accueil':
    default:
        $modeEdition = isset($_GET['edit']);
        if (isset($_SESSION['hote']) && !empty($_SESSION['hote']) && !$modeEdition) {
            ControleurAudit::afficherAuditComplet();
        } else {
            require __DIR__ . '/../src/Vue/formulaire_connexion.php';
        }
        break;
    
}