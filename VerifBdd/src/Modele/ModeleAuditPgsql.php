<?php

namespace App\VerifBdd\Modele;

use App\VerifBdd\Lib\ConnexionBaseDeDonnees;
use PDO;

/**
 * Classe ModeleAuditPgsql
 * 
 * Spécialisation du modèle d'audit pour le moteur de base de données PostgreSQL.
 * Cette classe hérite de ModeleBase et implémente les requêtes d'extraction spécifiques 
 * au dictionnaire de données standardisé (information_schema) ainsi qu'au catalogue 
 * système propriétaire de PostgreSQL (pg_catalog). Elle permet d'auditer la structure 
 * des tables, de vérifier les privilèges d'accès et d'extraire les journaux du serveur.
 */
class ModeleAuditPgsql extends ModeleBase {
    
    /**
     * Récupère la liste de toutes les tables physiques présentes dans un schéma donné.
     * 
     * Interroge la table système 'information_schema.tables' pour lister exclusivement 
     * les tables de base (BASE TABLE ), en excluant les vues, les tables système et 
     * les tables temporaires sur le périmètre du schéma spécifié en paramètre.
     * 
     * @param string $schema Le nom du schéma ciblé (ex: 'public', 'dtm').
     * @return array Tableau indexé contenant uniquement les noms textuels des tables identifiées.
     */
    public function recupererListeTables(string $schema): array {        
        $sql = "SELECT table_name 
                FROM information_schema.tables 
                WHERE table_schema = :schema
                AND table_type = 'BASE TABLE'
                ORDER BY table_name";
        return $this->executerRequete($sql, ['schema' => $schema], PDO::FETCH_COLUMN);        
    }
    
    /**
     * Récupère la structure d'une table avec détection de la clé primaire et de l'auto-incrément.
     * 
     * Effectue une jointure gauche (LEFT JOIN) entre le catalogue des colonnes de la table 
     * et le dictionnaire des contraintes d'intégrité relationnelle. Cette méthode permet 
     * de récupérer le type de donnée, la nullabilité, la valeur par défaut, et utilise 
     * des structures conditionnelles CASE WHEN pour repérer la présence de séquences PostgreSQL 
     * (nextval) définissant l'auto-incrément ainsi que les clés primaires réelles (PRIMARY KEY).
     * 
     * @param string $nomTable Le nom exact de la table physique à inspecter.
     * @param string $schema Le nom du schéma contenant la table cible.
     * @return array Tableau multidimensionnel associatif décrivant les propriétés techniques de chaque colonne.
     */
    public function recupererStructureTable(string $nomTable, string $schema): array {
        $sql = "SELECT c.column_name, c.data_type, c.is_nullable, c.column_default,
                CASE WHEN c.column_default LIKE '%nextval%' THEN 'OUI' ELSE 'NON' END as est_auto_inc,
                CASE WHEN pk.column_name IS NOT NULL THEN 'OUI' ELSE NULL END as est_vraie_pk
                FROM information_schema.columns c
                LEFT JOIN (
                    SELECT kcu.column_name
                    FROM information_schema.table_constraints tc
                    JOIN information_schema.key_column_usage kcu
                      On tc.constraint_name = kcu.constraint_name 
                     AND tc.table_schema = kcu.table_schema
                    WHERE tc.constraint_type = 'PRIMARY KEY'
                      AND tc.table_name = :table_name
                      AND tc.table_schema = :schema
                ) pk ON c.column_name = pk.column_name
                WHERE c.table_name = :table_name 
                  AND c.table_schema = :schema
                ORDER BY c.ordinal_position";

        return $this->executerRequete($sql, ['table_name' => $nomTable, 'schema' => $schema]);
    }
    
    /**
     * Récupère la liste des schémas accessibles pour l'utilisateur courant.
     * 
     * Requête la table de dictionnaire 'pg_catalog.pg_namespace' et applique la fonction 
     * système native 'has_schema_privilege' pour filtrer et ne conserver que les schémas 
     * sur lesquels le rôle de connexion actuel dispose du droit de lecture ou d'exécution (USAGE).
     * Exclut explicitement les schémas internes systèmes de PostgreSQL ('pg_%' et 'information_schema').
     * 
     * @return array Tableau indexé listant les noms des schémas exploitables par l'utilisateur.
     */
    public function recupererSchemasAccessibles(): array {
        $sql = "SELECT nspname AS schema_name
                FROM pg_catalog.pg_namespace
                WHERE has_schema_privilege(nspname, 'USAGE') 
                  AND nspname NOT LIKE 'pg_%' 
                  AND nspname != 'information_schema'
                ORDER BY nspname;";
                
        return $this->executerRequete($sql, [], PDO::FETCH_COLUMN);
    }
    
    /**
     * Vérifie si l'utilisateur actuellement connecté dispose du statut d'administrateur.
     * 
     * Interroge le catalogue 'pg_roles' pour analyser l'attribut de sécurité 'rolsuper' 
     * associé au compte système actif (current_user). Gère la spécificité du pilote PDO 
     * PostgreSQL qui peut renvoyer les valeurs booléennes sous forme de chaînes de caractères ('t' ou 'f').
     * 
     * @return bool True si l'utilisateur est un SuperUser PostgreSQL, False s'il s'agit d'un compte restreint.
     */
    public function estAdministrateur(): bool {
        $sql = "SELECT rolsuper FROM pg_roles WHERE rolname = current_user";
        $resultat = $this->executerRequete($sql);
        
        return (!empty($resultat) && ($resultat[0]['rolsuper'] === true || $resultat[0]['rolsuper'] === 't'));
    }

    /**
     * Récupère l'ensemble des rôles de connexion déclarés sur le serveur et leur statut.
     * 
     * Extrait du catalogue global de sécurité 'pg_roles' la liste nominative des comptes 
     * utilisateurs habilités à ouvrir une session réseau active ('rolcanlogin = true'). Un 
     * traitement par expression conditionnelle convertit le privilège de super-utilisateur en entier binary (1 ou 0).
     * 
     * @return array Tableau de tableaux associatifs contenant le nom des utilisateurs et leur niveau d'administration.
     */
    public function recupererDroitsTousUtilisateurs(): array {
        $sql = "SELECT rolname AS utilisateur, 
                    CASE WHEN rolsuper THEN 1 ELSE 0 END AS est_admin
                FROM pg_roles 
                WHERE rolcanlogin = true 
                ORDER BY rolname";
        return $this->executerRequete($sql);
    }

    /**
     * Récupère les privilèges sur les tables associés au rôle utilisateur courant.
     * 
     * Interroge la vue de conformité 'information_schema.role_table_grants' afin de lister 
     * l'ensemble des droits explicites (SELECT, INSERT, UPDATE, DELETE) accordés à 
     * l'utilisateur connecté sur les différentes tables du dictionnaire.
     * 
     * @return array Tableau regroupant le nom du schéma, de la table et la nature du privilège accordé.
     */
    public function recupererDroitsUtilisateurCourant(): array {
        $sql = "SELECT table_schema, table_name, privilege_type 
                FROM information_schema.role_table_grants 
                WHERE grantee = current_user
                ORDER BY table_schema, table_name";
        return $this->executerRequete($sql);
    }
    
    /**
     * Récupère la synthèse exhaustive des privilèges sur les tables pour tous les rôles du serveur.
     * 
     * Extrait l'intégralité de la table 'information_schema.role_table_grants' sans appliquer 
     * de restriction sur le bénéficiaire (grantee). Cette méthode est réservée à l'usage exclusif 
     * du panneau d'administration pour obtenir une cartographie complète des droits d'accès.
     * 
     * @return array Tableau multidimensionnel associatif trié par utilisateur, schéma et table.
     */
    public function recupererTousPrivilegesDetails(): array {
        $sql = "SELECT grantee AS utilisateur, table_schema, table_name, privilege_type 
                FROM information_schema.role_table_grants
                ORDER BY utilisateur, table_schema, table_name";
        return $this->executerRequete($sql);
    }
    
    /**
     * Vérifie l'état d'activation du système de collecte des journaux (logs) du serveur PostgreSQL.
     * 
     * Exécute la fonction système de configuration 'current_setting' sur le paramètre moteur 
     * 'logging_collector'. Ce paramètre détermine si PostgreSQL redirige les captures d'erreurs 
     * et d'activité vers des fichiers textes dédiés au sein du système de fichiers de l'hôte.
     * 
     * @return bool True si le mécanisme de centralisation est actif ('on'), False dans le cas contraire.
     */
    public function verifierLoggingCollector(): bool {
        $sql = "SELECT current_setting('logging_collector') AS etat";
        $resultat = $this->executerRequete($sql);
        return (!empty($resultat) && $resultat[0]['etat'] === 'on');
    }

    /**
     * Récupère la liste des fichiers de logs gérés par le serveur PostgreSQL.
     * 
     * Exécute la fonction système intégrée 'pg_ls_logdir()', qui liste le contenu physique 
     * du répertoire d'écriture des logs configuré par le SGBD. Retourne des informations de bas niveau 
     * indispensables à l'administration des fichiers (nom, taille en octets, date de modification).
     * 
     * @return array Tableau de fichiers journaux classés par ordre chronologique inverse de modification.
     */
    public function recupererListeLogsServeur(): array {
        $sql = "SELECT name, size, modification 
                FROM pg_ls_logdir() 
                ORDER BY modification DESC";
        return $this->executerRequete($sql);
    }

    /**
     * Extrait une portion contrôlée du contenu brut d'un fichier de log spécifique.
     * 
     * Utilise la fonction de sécurité intégrée 'pg_read_file()' pour lire le fichier journal. 
     * Afin de prévenir tout dépassement de mémoire (Buffer Overflow) ou saturation de la RAM 
     * lors de l'ouverture de logs volumineux, la fonction calcule dynamiquement un décalage 
     * de lecture (Offset) à l'aide de 'pg_stat_file()' pour extraire exclusivement les 50 000 
     * derniers octets (les lignes les plus récentes) du fichier. Le chemin est strictement 
     * préfixé par le sous-répertoire 'log/' pour contraindre la lecture au périmètre autorisé par le SGBD.
     * 
     * @param string $nomFichier Le nom strict du fichier de log à lire (ex: 'postgresql-2026-05-26.log').
     * @return string Le flux textuel brut des dernières lignes lues, ou une chaîne vide en cas d'absence de données.
     */
    public function lireBrutLog(string $nomFichier): string {
        $sql = "SELECT pg_read_file(
                    'log/' || :fichier, 
                    GREATEST(0, (SELECT size FROM pg_stat_file('log/' || :fichier)) - 50000), 
                    50000
                ) AS contenu";

        $res = $this->executerRequete($sql, ['fichier' => $nomFichier]);
        return $res[0]['contenu'] ?? '';
    }
}