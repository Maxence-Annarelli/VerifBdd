<?php

namespace App\VerifBdd\Modele;

use PDO;

/**
 * Classe ModeleAuditMariadb
 * * Spécialisation du modèle d'audit pour les moteurs relationnels MariaDB et MySQL.
 * Cette classe hérite de ModeleBase et implémente les requêtes d'analyse basées sur le standard
 * de métadonnées 'information_schema' ainsi que sur le dictionnaire de droits natif 'mysql'.
 * Elle automatise la détection de la conformité de l'architecture des tables et la traçabilité des logs.
 */
class ModeleAuditMariadb extends ModeleBase {
    
    /**
     * Récupère la liste de toutes les tables physiques présentes dans la base de données courante.
     * * Interroge le catalogue système 'information_schema.tables' en appliquant la fonction native
     * 'DATABASE()' pour cibler exclusivement le périmètre de la session de connexion en cours.
     * Filtre les lignes pour ne conserver que les tables physiques de base ('BASE TABLE').
     * * @param string $schema Paramètre hérité non utilisé directement (le périmètre est dicté par DATABASE()).
     * * @return array Tableau indexé contenant uniquement la liste nominative des tables trouvées.
     */
    public function recupererListeTables(string $schema): array {        
        $sql = "SELECT table_name
                FROM information_schema.tables 
                WHERE table_schema = DATABASE()
                AND table_type = 'BASE TABLE'
                ORDER BY table_name";
        return $this->executerRequete($sql, [], PDO::FETCH_COLUMN);        
    }
    
    /**
     * Extrait les propriétés techniques des colonnes d'une table (type, nullabilité, défauts, clés).
     * * Parcourt la table système 'information_schema.columns' sur la table ciblée et sur la base
     * active via 'DATABASE()'. Utilise une structure 'CASE WHEN' sur le champ 'column_key' afin
     * de lever le drapeau d'intégrité relationnelle 'est_vraie_pk' si la valeur correspond à 'PRI'.
     * * @param string $nomTable Le nom de la table à analyser.
     * @param string $schema Le nom du schéma de données (périmètre forcé par la fonction DATABASE()).
     * * @return array Tableau multidimensionnel associatif regroupant les métadonnées de chaque colonne.
     */
    public function recupererStructureTable(string $nomTable, string $schema): array {
        $sql = "SELECT 
                    column_name AS column_name, 
                    data_type AS data_type, 
                    is_nullable AS is_nullable, 
                    column_default AS column_default,
                    CASE WHEN column_key = 'PRI' THEN 'OUI' ELSE NULL END AS est_vraie_pk
                FROM information_schema.columns
                WHERE table_name = :table_name 
                  AND table_schema = DATABASE()
                ORDER BY ordinal_position";

        return $this->executerRequete($sql, ['table_name' => $nomTable]);
    }

    /**
     * Récupère la liste des bases de données de l'instance accessibles pour l'utilisateur.
     * * Interroge la table de dictionnaire 'information_schema.schemata' afin de remonter les bases.
     * Applique une clause d'exclusion stricte pour masquer les bases techniques internes et
     * propriétaires du moteur ('information_schema', 'mysql', 'performance_schema', 'sys').
     * * @return array Tableau indexé listant les bases exploitables.
     */
    public function recupererSchemasAccessibles(): array {
        $sql = "SELECT schema_name    
                FROM information_schema.schemata 
                WHERE schema_name NOT IN ('information_schema', 'mysql', 'performance_schema', 'sys')";
        return $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
    }
    
    /**
     * Analyse les privilèges globaux affectés au rôle de l'utilisateur de connexion actuel.
     * * Exécute l'instruction d'administration native 'SHOW GRANTS FOR CURRENT_USER()'.
     * La fonction boucle sur le jeu de lignes renvoyé et passe les chaînes en majuscules pour
     * intercepter les privilèges totaux de niveau serveur ('ALL PRIVILEGES ON *.*') ou la
     * présence du droit d'administration global ('SUPER') appliqué sur l'ensemble des catalogues ('ON *.*').
     * * @return bool True si l'utilisateur possède des droits d'administration globaux, False s'il s'agit d'un profil restreint.
     */
    public function estAdministrateur(): bool {
        try {
            $sql = "SHOW GRANTS FOR CURRENT_USER()";
            $lignes = $this->executerRequete($sql);

            if (empty($lignes)) return false;

            foreach ($lignes as $ligne) {
                $grant = array_values($ligne)[0];
                $grantMaj = strtoupper($grant);

                if (str_contains($grantMaj, 'ALL PRIVILEGES ON *.*')) {
                    return true;
                }
                if (str_contains($grantMaj, 'ON *.*') && str_contains($grantMaj, 'SUPER')) {
                    return true;
                }
            }

            return false;
            
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Récupère l'intégralité des utilisateurs système déclarés sur l'instance MariaDB.
     * * Requête la table de dictionnaire maîtresse 'mysql.user' (nécessite les privilèges d'administration).
     * Utilise une instruction conditionnelle 'CASE WHEN' sur le champ 'Super_priv' pour traduire le droit
     * d'administration en un booléen binaire entier (1 pour administrateur, 0 pour utilisateur standard).
     * * @return array Tableau de lignes associatives recensant le compte utilisateur, l'hôte d'accès et le drapeau admin.
     */
    public function recupererDroitsTousUtilisateurs(): array {
        $sql = "SELECT 
                    User AS utilisateur, 
                    Host AS hote, 
                    CASE WHEN Super_priv = 'Y' THEN 1 ELSE 0 END AS est_admin 
                FROM mysql.user 
                ORDER BY User";
        return $this->executerRequete($sql);
    }

    /**
     * Extrait la liste des privilèges explicites détenus par le compte utilisateur courant.
     * * Combine via l'opérateur 'UNION' deux requêtes d'extraction. La première cible les privilèges globaux
     * appliqués à l'échelle d'une base ('information_schema.SCHEMA_PRIVILEGES'), et la seconde extrait les droits
     * fins accordés sur des tables spécifiques ('information_schema.TABLE_PRIVILEGES'). La fonction
     * 'SUBSTRING_INDEX' isole le nom de l'utilisateur en purgeant le suffixe d'hôte (ex : 'usrstg@%').
     * * @return array Tableau associatif regroupant la base, la table concernée et l'action autorisée (privilege_type).
     */
    public function recupererDroitsUtilisateurCourant(): array {
        $sql = "
            SELECT TABLE_SCHEMA AS table_schema, 'Toutes les tables (*)' AS table_name, PRIVILEGE_TYPE AS privilege_type
            FROM information_schema.SCHEMA_PRIVILEGES
            WHERE GRANTEE LIKE CONCAT('%''', SUBSTRING_INDEX(CURRENT_USER(), '@', 1), '''%')
            
            UNION
            
            SELECT TABLE_SCHEMA AS table_schema, TABLE_NAME AS table_name, PRIVILEGE_TYPE AS privilege_type
            FROM information_schema.TABLE_PRIVILEGES
            WHERE GRANTEE LIKE CONCAT('%''', SUBSTRING_INDEX(CURRENT_USER(), '@', 1), '''%')
            
            ORDER BY table_schema, table_name
        ";
        return $this->executerRequete($sql);
    }
    
    /**
     * Extrait la cartographie complète des droits et privilèges pour l'ensemble des comptes utilisateurs.
     * * Effectue une opération d'UNION entre le dictionnaire des privilèges de schémas et de tables.
     * Les fonctions 'REPLACE' et 'SUBSTRING_INDEX' nettoient les guillemets et délimitations réseaux pour
     * extraire le nom utilisateur brut. Cette synthèse globale alimente l'affichage d'administration.
     * * @return array Tableau de tableaux associatifs (utilisateur, base cible, table, type de privilège).
     */
    public function recupererTousPrivilegesDetails(): array {
        $sql = "
            SELECT 
                REPLACE(SUBSTRING_INDEX(GRANTEE, '@', 1), '''', '') AS utilisateur,
                TABLE_SCHEMA AS table_schema, 
                'Toutes les tables (*)' AS table_name, 
                PRIVILEGE_TYPE AS privilege_type
            FROM information_schema.SCHEMA_PRIVILEGES
            UNION
            SELECT 
                REPLACE(SUBSTRING_INDEX(GRANTEE, '@', 1), '''', '') AS utilisateur,
                TABLE_SCHEMA AS table_schema, 
                TABLE_NAME AS table_name, 
                PRIVILEGE_TYPE AS privilege_type
            FROM information_schema.TABLE_PRIVILEGES
            
            ORDER BY table_schema, table_name
        ";
        return $this->executerRequete($sql);
    }
    
    /**
     * Valide l'état d'activation et le format du système de journalisation (General Log) de MariaDB.
     * * Analyse les variables globales du serveur '@@global.general_log' (indicateur d'activation) et
     * '@@global.log_output' (mécanisme de stockage). La méthode s'assure que la journalisation est active
     * et qu'elle cible explicitement l'écriture dans une table système ('TABLE') afin de pouvoir être requêtée.
     * * @return bool True si les journaux globaux sont actifs et lisibles via SQL, False dans le cas contraire.
     */
    public function verifierLogTableActive(): bool {
        $sql = "SELECT @@global.general_log AS etat, @@global.log_output AS type_sortie";
        $resultat = $this->executerRequete($sql);
        
        if (empty($resultat)) return false;
        
        $etat = $resultat[0]['etat'];
        $sortie = strtoupper($resultat[0]['type_sortie']);
        
        return ($etat == '1' || $etat === 'ON') && str_contains($sortie, 'TABLE');
    }

    /**
     * Extrait les 25 dernières entrées d'activité consignées dans les journaux du serveur.
     * * Interroge la table de log native 'mysql.general_log'. L'instruction applique un tri par ordre
     * chronologique inverse ('ORDER BY event_time DESC') associé à une clause
     * 'LIMIT 25' afin de protéger les serveurs de production contre toute saturation de mémoire vive.
     * * @return array Tableau associatif listant l'horodatage, l'hôte d'origine, le type de commande et l'argument SQL exécuté pour le log.
     */
    public function extraireLogsServeur(): array {
        $sql = "SELECT event_time, user_host, command_type, argument 
                FROM mysql.general_log 
                ORDER BY event_time DESC 
                LIMIT 25";
        return $this->executerRequete($sql);
    }
}