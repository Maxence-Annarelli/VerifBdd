<?php

namespace App\VerifBdd\Lib;

use PDO;
use App\VerifBdd\Utils\Logger;

/**
 * Classe ConnexionBaseDeDonnees
 * * Centralise et restreint l'accès aux serveurs de bases de données via le design pattern Singleton.
 * Assure qu'une seule instance de connexion PDO n'est instanciée et partagée tout au long du cycle 
 * de vie de la requête HTTP, limitant l'empreinte mémoire et la consommation de sockets réseau.
 */
class ConnexionBaseDeDonnees {
    
    /** @var ConnexionBaseDeDonnees|null Référence l'instance unique de la classe pour le mécanisme du Singleton. */
    private static ?ConnexionBaseDeDonnees $instance = null;
    
    /** @var PDO Instance native du pilote PHP Data Objects servant aux exécutions de requêtes. */
    private PDO $pdo;

    /**
     * Constructeur de classe privé.
     * * Empêche l'instanciation directe via l'opérateur "new" en dehors de la classe.
     * Extrait les variables d'authentification de la session, bâtit dynamiquement la chaîne de 
     * connexion (DSN) propre au SGBD ciblé, puis initialise l'objet PDO en mode d'exception strict.
     * @return void
     * @throws \Exception Si le pilote échoue à ouvrir le canal de communication réseau avec le serveur.
     */
    private function __construct() {
        // 1. Récupération des infos
        $login = $_SESSION['login'];
        $mdp = $_SESSION['mdp'];
        $hote = $_SESSION['hote'];
        $port = $_SESSION['port'];
        $bd = $_SESSION['bd']; 
        $type_bdd = $_SESSION['type_bdd'] ?? 'pgsql';
        $role_oracle = $_SESSION['role_oracle'] ?? '';
       
        
        // 2. Définition du DSN (Data Source Name) via un Switch
        switch ($type_bdd) {
            case 'mariadb':
                $dsn = "mysql:host=$hote;port=$port;dbname=$bd;charset=utf8mb4";
                break;
            
            case 'oracle':
                $dsn = "oci:dbname=(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$hote)(PORT=$port))(CONNECT_DATA=(SID=$bd)));charset=AL32UTF8";                
                break;
            
            case 'pgsql':
            default:
                $dsn = "pgsql:host=$hote;port=$port;dbname=$bd";
                break;
        }

        // 3. On tente la connexion avec un Try/Catch
        try {
            $this->pdo = new PDO($dsn, $login, $mdp);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            Logger::ecrireLog('INFO', "Connexion BDD établie avec succès sur $hote (Base: $bd, Moteur: $type_bdd)", 'ConnexionBDD');
            
        } catch (\PDOException $e) {
            Logger::ecrireLog('ERR', "Échec critique de connexion BDD ($type_bdd) : " . $e->getMessage(), 'ConnexionBDD');
            
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Point d'accès public et global permettant de récupérer le connecteur de base de données.
     * * Appelle la méthode d'auto-instanciation interne et retourne directement la propriété PDO 
     * encapsulée, rendant l'interface PDO disponible pour l'ensemble des modèles de l'application.
     * @return PDO Instance du pilote de connexion active et configurée.
     */
    public static function getPdo(): PDO {
        return self::getInstance()->pdo;
    }
    
    /**
     * Gère l'auto-instanciation unique de la classe (Cœur logique du Singleton).
     * * Analyse la propriété statique d'instance : si elle est nulle, invoque le constructeur 
     * privé pour créer l'objet en mémoire, puis retourne systématiquement cette référence unique.
     * @return ConnexionBaseDeDonnees L'instance unique de gestion de la connectivité.
     */
    private static function getInstance(): ConnexionBaseDeDonnees {
      if (is_null(self::$instance)) {
           self::$instance = new ConnexionBaseDeDonnees();
      }
        return self::$instance;
    }
}