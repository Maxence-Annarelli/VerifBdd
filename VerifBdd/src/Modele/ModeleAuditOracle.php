<?php

namespace App\VerifBdd\Modele;

use PDO;

/**
 * Classe ModeleAuditOracle
 * Implémentation du modèle d'audit pour les systèmes de gestion de bases de données Oracle.
 * Cette classe hérite de ModeleBase et encapsule l'ensemble des requêtes nécessaires 
 * à l'analyse du dictionnaire de données et des vues de performances d'Oracle (v$sql, all_tables).
 * Elle intègre des mécanismes d'adaptation dynamique aux versions (10g à 19c) et prend en charge
 * le découpage des objets textuels volumineux (CLOB) côté serveur.
 */
class ModeleAuditOracle extends ModeleBase {

    /**
     * Récupère la liste des tables associées à un propriétaire (schéma) spécifique.
     * * Interroge la vue système globale 'all_tables' pour extraire les tables physiques
     * dont le champ 'owner' correspond à la valeur fournie. Le nom du propriétaire est
     * converti en majuscules en amont pour respecter la sensibilité à la casse par défaut d'Oracle.
     * * @param string $proprietaire Le nom du propriétaire du schéma à auditer (ex: 'USRSTG').
     * * @return array Tableau indexé contenant la liste textuelle des noms de tables identifiées.
     */
    public function recupererListeTables(string $proprietaire): array {
        $proprietaire = strtoupper($proprietaire);

        $sql = "SELECT table_name 
                FROM all_tables 
                WHERE owner = :owner 
                ORDER BY table_name ASC";

        return $this->executerRequete($sql, ['owner' => $proprietaire], PDO::FETCH_COLUMN);
    }
    
    /**
     * Vérifie de manière préventive si le dictionnaire de données supporte l'auto-incrément natif.
     * * Contrôle si la colonne 'IDENTITY_COLUMN' est présente au sein de la table système
     * 'all_tab_columns'. Cette méthode permet de valider si l'instance Oracle cible est en version
     * 12c ou supérieure (support de l'auto-incrément natif) ou s'il s'agit d'une version héritée (11g).
     * * @return bool True si la colonne de dictionnaire existe (Oracle 12c+), False en cas d'erreur ou d'absence.
     */
    private function supporteAutoIncrementNatif(): bool {
        $sql = "SELECT 1 
                FROM all_tab_columns 
                WHERE table_name = 'ALL_TAB_COLUMNS' 
                AND column_name = 'IDENTITY_COLUMN'";
        try {
            $resultat = $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
            return !empty($resultat);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Récupère la structure descriptive d'une table donnée (colonnes, types, nullabilité, clés primaires).
     * * Construit une requête d'extraction sur 'all_tab_columns' en injectant dynamiquement la colonne
     * d'identité 'identity_column' uniquement si le serveur supporte cette fonctionnalité native.
     * La clé primaire (PK) est extraite via une sous-requête corrélée effectuant une jointure entre
     * les vues système 'all_cons_columns' et 'all_constraints' sur le type de contrainte 'P'.
     * * @param string $nomTable Le nom exact de la table à auditer.
     * @param string $proprietaire Le propriétaire (schéma) auquel appartient la table.
     * * @return array Tableau associatif regroupant le nom, le type, la nullabilité, la valeur par défaut,
     * le drapeau d'auto-incrément (-1 si non applicable, 1 si actif, 0 si absent) et l'indicateur de clé primaire.
     */
    public function recupererStructureTable(string $nomTable, string $proprietaire): array {
        $nomTable = strtoupper($nomTable);
        $proprietaire = strtoupper($proprietaire);

        // 1. Détection de la version pour l'auto-incrément
        $colIdentity = $this->supporteAutoIncrementNatif() ? "cols.identity_column" : "'NO'";

        // 2. Requête dynamique
        $sql = "SELECT 
                    cols.column_name as \"column_name\",
                    cols.data_type as \"data_type\",     
                    cols.nullable as \"is_nullable\",
                    cols.data_default as \"column_default\", 
                    
                    CASE 
                        WHEN $colIdentity = 'N_A' THEN -1
                        WHEN $colIdentity = 'YES' THEN 1 
                        ELSE 0 
                    END as \"is_auto_inc\",
                    
                    (SELECT count(*)
                     FROM all_cons_columns acc
                     JOIN all_constraints ac ON acc.constraint_name = ac.constraint_name
                     WHERE ac.constraint_type = 'P' 
                     AND acc.table_name = :tab 
                     AND acc.column_name = cols.column_name
                     AND acc.owner = :own) as \"is_pk\"
                FROM all_tab_columns cols
                WHERE cols.table_name = :tab
                AND cols.owner = :own
                ORDER BY cols.column_id";
                
        return $this->executerRequete($sql, ['tab' => $nomTable, 'own' => $proprietaire]);
    }
    
    /**
     * Liste l'intégralité des propriétaires (schémas/utilisateurs) déclarés dans la base.
     * * Parcourt la vue 'all_tables' pour en extraire la liste distincte des comptes 'owner'
     * ayant au moins une table rattachée. Cette liste sert de référentiel pour le basculement
     * dynamique de schéma au niveau de l'interface utilisateur.
     * * @return array Tableau indexé contenant les noms des schémas disponibles.
     */
    public function recupererSchemasAccessibles(): array {
        $sql = "SELECT DISTINCT owner FROM all_tables ORDER BY owner ASC";
        
        return $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
    }

    /**
     * Valide si le compte utilisateur actuellement connecté possède le rôle de haut niveau 'DBA'.
     * * Interroge la table système en mémoire 'session_roles' pour comptabiliser la présence
     * explicite du privilège système 'DBA' au cours de la session active de connexion.
     * * @return bool True si le rôle 'DBA' est actif sur la session, False dans le cas contraire.
     */
    public function estAdministrateur(): bool {
        try {
            $sql = "SELECT count(*) FROM session_roles WHERE role = 'DBA'";
            $resultat = $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
            
            return (!empty($resultat) && $resultat[0] > 0);
        } catch (\Exception $e) {
            return false; 
        }
    }

    /**
     * Récupère la cartographie des comptes utilisateurs de l'instance avec leurs propriétés de sécurité.
     * * Méthode d'administration qui interroge la table maîtresse 'dba_users'. Afin de garantir
     * la rétrocompatibilité (évitement de l'erreur d'exécution ORA-00904 sur colonne inexistante), la fonction
     * analyse d'abord les colonnes disponibles et injecte des briques SQL dynamiques pour les champs
     * introduits dans les versions récentes (dernière connexion, méthode de hachage, statut d'édition).
     * * @return array Tableau multidimensionnel associatif recensant l'état des comptes, profils,
     * tablespaces, dates clés et indicateur du rôle d'administration global (est_admin).
     */
    public function recupererDroitsTousUtilisateurs(): array {
        // 1. On scanne le terrain : quelles colonnes existent sur ce serveur ?
        $colonnesExistantes = $this->recupererColonnesDbaUsers();

        // 2. On prépare nos "briques" SQL dynamiques
        $colAuthType       = in_array('AUTHENTICATION_TYPE', $colonnesExistantes) ? "u.authentication_type" : "'N/A'";
        $colEdition        = in_array('EDITIONS_ENABLED', $colonnesExistantes) ? "u.editions_enabled" : "'N/A'";
        $colOracleMaint    = in_array('ORACLE_MAINTAINED', $colonnesExistantes) ? "u.oracle_maintained" : "'N'";
        $colPassVersions   = in_array('PASSWORD_VERSIONS', $colonnesExistantes) ? "u.password_versions" : "'N/A'";
        $colCommon         = in_array('COMMON', $colonnesExistantes) ? "u.common" : "'NO'";
        $colLastLogin      = in_array('LAST_LOGIN', $colonnesExistantes) ? "TO_CHAR(u.last_login, 'DD/MM/YYYY HH24:MI')" : "'N/A'";
        $colPassChangeDate = in_array('PASSWORD_CHANGE_DATE', $colonnesExistantes) ? "TO_CHAR(u.password_change_date, 'DD/MM/YYYY')" : "'N/A'";

        // 3. On assemble la requête finale avec nos briques sécurisées
        $sql = "SELECT 
                    u.username AS \"utilisateur\", 
                    'Serveur Oracle' AS \"hote\", 
                    u.account_status AS \"statut_compte\",
                    u.profile AS \"profil\",
                    u.default_tablespace AS \"tablespace_defaut\",
                    u.temporary_tablespace AS \"tablespace_temp\",
                    TO_CHAR(u.created, 'DD/MM/YYYY') AS \"date_creation\",
                    TO_CHAR(u.expiry_date, 'DD/MM/YYYY') AS \"date_expiration\",
                    
                    $colAuthType AS \"auth_type\",
                    $colEdition AS \"edition_active\",
                    $colOracleMaint AS \"est_systeme\",
                    $colPassVersions AS \"version_hash\",
                    $colCommon AS \"est_commun\",
                    $colLastLogin AS \"derniere_connexion\",
                    $colPassChangeDate AS \"date_changement_mdp\", 
                    
                    CASE WHEN EXISTS (
                        SELECT 1 FROM dba_role_privs d 
                        WHERE d.grantee = u.username AND d.granted_role = 'DBA'
                    ) THEN 1 ELSE 0 END AS \"est_admin\"
                    
                FROM dba_users u
                ORDER BY u.username";
                
        return $this->executerRequete($sql);
    }

    /**
     * Extrait le détail des rôles globaux attribués à chaque utilisateur du système.
     * * Requête la vue d'administration 'dba_role_privs' pour obtenir la correspondance
     * entre les bénéficiaires (grantee) et les rôles système Oracle associés.
     * * @return array Tableau de résultats associant les comptes à leurs rôles, ou tableau vide en cas de restriction d'accès.
     */
    public function recupererTousPrivilegesDetails(): array {
        $sql = "
            SELECT 
                grantee AS \"utilisateur\",
                'SÉCURITÉ ORACLE' AS \"table_schema\", 
                'Synthèse globale' AS \"table_name\", 
                granted_role AS \"privilege_type\"
            FROM dba_role_privs
        ";
        
        try {
            return $this->executerRequete($sql);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Récupère les rôles système affectés exclusivement à l'utilisateur connecté courant.
     * * Interroge la vue de privilèges locale 'user_role_privs' pour lister les rôles système
     * attribués au compte applicatif en cours d'utilisation.
     * * @return array Tableau associatif listant les privilèges de l'utilisateur actif.
     */
    public function recupererDroitsUtilisateurCourant(): array {
        $sql = "
            SELECT 
                username AS \"utilisateur\",
                'SÉCURITÉ ORACLE' AS \"table_schema\", 
                'Rôles attribués' AS \"table_name\", 
                granted_role AS \"privilege_type\"
            FROM user_role_privs
        ";
        
        return $this->executerRequete($sql);
    }
    
    /**
     * Extrait les dernières entrées des journaux d'alerte système (Alert Logs) du serveur Oracle.
     * * Exécute une requête d'extraction sur la table de diagnostic interne 'v$diag_alert_ext'.
     * Utilise une sous-requête imbriquée (Subquery) afin de trier chronologiquement l'activité
     * la plus récente ('originating_timestamp DESC') avant d'appliquer le filtre de limitation
     * d'enregistrement 'ROWNUM <= 500', indispensable sous Oracle pour assurer un lissage mémoire stable.
     * * @return array Tableau indexé contenant l'horodatage formaté et le message texte des logs système.
     * @throws \Exception Si l'accès à la table de diagnostic ou à l'infrastructure ADR d'Oracle échoue.
     */
    public function extraireLogsServeur(): array {
        $sql = "SELECT \"date_log\", \"message_log\" FROM (
                    SELECT 
                        TO_CHAR(originating_timestamp, 'YYYY-MM-DD HH24:MI:SS') AS \"date_log\",
                        message_text AS \"message_log\"
                    FROM v\$diag_alert_ext
                    ORDER BY originating_timestamp DESC
                ) 
                WHERE ROWNUM <= 500";
        try {
            return $this->executerRequete($sql);
        } catch (\Exception $e) {
            throw new \Exception("Erreur SQL Oracle : " . $e->getMessage());
        }
    }
    
    /**
     * Analyse les requêtes en mémoire vive (RAM) et implémente le chunking pour les requêtes volumineuses (CLOB).
     * * Méthode d'audit de performance interrogeant la vue dynamique 'v$sql'. Pour contourner la limitation
     * du pilote PDO_OCI qui tronque les objets de grande taille (CLOB), la requête SQL sollicite la fonction
     * système 'DBMS_LOB.SUBSTR' pour découper le champ 'sql_fulltext' en 9 segments successifs de 4000 caractères.
     * Le code PHP boucle ensuite sur les lignes brutes pour réassembler (recoller) textuellement la requête SQL
     * complète (jusqu'à 32 765 caractères vu dans la bd) avant de purger les colonnes temporaires pour optimiser la RAM applicative.
     * Intègre des filtres optionnels d'exclusion des comptes système internes et un tri sur le temps total ou moyen.
     * * @param string|null $schemaCible Le nom du schéma à filtrer (ex : 'SIG'), ou null pour ne pas appliquer de filtre.
     * @param bool $exclureSysteme Si positionné à True, élimine le bruit des comptes internes Oracle (SYS, SYSTEM...).
     * @param string $critereTri Détermine la colonne de tri principale ('moyen' pour le temps d'exécution moyen, 'total' par défaut).
     * * @return array Tableau associatif listant le Top 20 des requêtes (code SQL réassemblé, exécutions, temps en secondes).
     */
    public function recupererTopRequetesSql(?string $schemaCible = null, bool $exclureSysteme = true, string $critereTri = 'total'): array {
        if (!$this->estAdministrateur()) {
            return [];
            return [];
        }

        $conditions = [
            "sql_text NOT LIKE '%v\$sql%'",
            "sql_text NOT LIKE '%v\$session%'"
        ];
        $params = [];

        if (!empty($schemaCible) && $schemaCible !== 'TOUS') {
            $conditions[] = "parsing_schema_name = :schema";
            $params['schema'] = strtoupper($schemaCible);
        } 
        
        if ($exclureSysteme) {
            $conditions[] = "parsing_schema_name NOT IN ('SYS', 'SYSTEM', 'DBSNMP', 'SYSMAN', 'OUTLN', 'XDB', 'MDSYS', 'EXFSYS', 'WMSYS', 'APPQOSSYS', 'OJVMSYS', 'CTXSYS', 'ORDSYS', 'ORDDATA', 'ORACLE_OCM')";
        }

        $whereClause = implode(" AND ", $conditions);
        
        $orderClause = ($critereTri === 'moyen') 
            ? "(elapsed_time / DECODE(executions, 0, 1, executions)) DESC" 
            : "elapsed_time DESC";

        $sql = "SELECT * FROM (
                    SELECT
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 1) AS \"req_p1\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 4001) AS \"req_p2\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 8001) AS \"req_p3\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 12001) AS \"req_p4\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 16001) AS \"req_p5\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 20001) AS \"req_p6\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 24001) AS \"req_p7\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 28001) AS \"req_p8\",
                        DBMS_LOB.SUBSTR(sql_fulltext, 4000, 32001) AS \"req_p9\",
                        parsing_schema_name AS \"schema_cible\",
                        executions AS \"nb_executions\",
                        ROUND(elapsed_time / 1000000, 2) AS \"temps_total_sec\",
                        ROUND((elapsed_time / 1000000) / DECODE(executions, 0, 1, executions), 4) AS \"temps_moyen_sec\",
                        TO_CHAR(last_active_time, 'DD/MM/YYYY HH24:MI:SS') AS \"derniere_activite\"
                    FROM v\$sql
                    WHERE $whereClause
                    ORDER BY $orderClause
                ) 
                WHERE ROWNUM <= 20";

        // 1. On récupère les données brutes morcelées
        $lignesBrutes = $this->executerRequete($sql, $params);
        $resultatsFinaux = [];

        // 2. On reconstruit la requête SQL complète
        foreach ($lignesBrutes as $ligne) {
            $requeteComplete = ($ligne['req_p1'] ?? '') 
                             . ($ligne['req_p2'] ?? '') 
                             . ($ligne['req_p3'] ?? '') 
                             . ($ligne['req_p4'] ?? '')
                             . ($ligne['req_p5'] ?? '')
                             . ($ligne['req_p6'] ?? '')
                             . ($ligne['req_p7'] ?? '')
                             . ($ligne['req_p8'] ?? '')
                             . ($ligne['req_p9'] ?? '');

            $ligne['requete_sql'] = $requeteComplete;
            
            if (str_starts_with($ligne['temps_moyen_sec'], ',') || str_starts_with($ligne['temps_moyen_sec'], '.')) {
                $ligne['temps_moyen_sec'] = '0' . $ligne['temps_moyen_sec'];
            }
            if (str_starts_with($ligne['temps_total_sec'], ',') || str_starts_with($ligne['temps_total_sec'], '.')) {
                $ligne['temps_total_sec'] = '0' . $ligne['temps_total_sec'];
            }

            // Libération de la mémoire des fragments bruts
            unset(
                $ligne['req_p1'], $ligne['req_p2'], $ligne['req_p3'], 
                $ligne['req_p4'], $ligne['req_p5'], $ligne['req_p6'], 
                $ligne['req_p7'], $ligne['req_p8'], $ligne['req_p9']
            );

            $resultatsFinaux[] = $ligne;
        }

        return $resultatsFinaux;
    }
    
    /**
     * Analyse la structure physique des métadonnées de la table d'administration 'DBA_USERS'.
     * * Interroge la table du dictionnaire 'dba_tab_columns' pour lister l'ensemble des noms
     * de colonnes réels. Cette étape d'introspection permet de s'assurer de la présence des champs
     * système avant l'exécution de requêtes globales, prévenant ainsi les ruptures de compatibilité.
     * * @return array Tableau de chaînes de caractères contenant les noms des colonnes existantes en majuscules.
     */
    private function recupererColonnesDbaUsers(): array {
        $sql = "SELECT column_name 
                FROM dba_tab_columns 
                WHERE table_name = 'DBA_USERS'";
                
        try {
            return $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
        } catch (\Exception $e) {
            return [];
        }
    }
}