<?php

namespace App\VerifBdd\Config;

/**
 * Classe UiConfig
 * * Centralise la configuration visuelle, textuelle et les dictionnaires de l'IHM.
 * Regroupe les correspondances entre les anomalies métiers, les libellés de bannières, 
 * les libellés de badges et la classification des privilèges SQL par SGBD.
 */
class UiConfig
{
    /**
     * Associe les codes numériques de gravité d'anomalie à leurs classes CSS respectives.
     * * Utilisé par l'IHM pour appliquer des codes couleurs adaptés (Vert, Orange, Rouge).
     * * @return array Tableau associatif indexé par le niveau de gravité (0 à 2).
     */
    public static function getClassesNiveaux(): array
    {
        return [ 0 => 'statut-ok',
            1 => 'statut-warning',
            2 => 'statut-error'];
    }

    /**
     * Restitue la table de correspondance des messages explicites d'anomalies de structure.
     * * Fournit le texte détaillé d'IHM et la classe de danger pour chaque anomalie identifiée.
     * Centralise les libellés d'audit de clés primaires, de nomenclature et de casse multi-SGBD.
     * * @return array Tableau associatif indexé par le code d'erreur interne de l'application.
     */
    public static function getMessagesDetailles(): array
    {
        return [
            "PK manquante" => [
                'txt' => 'La clé primaire is introuvable.', 
                'classe' => 'error'
            ],
            "Casse mixte" => [
                'txt' => 'Mélange majuscules/minuscules détecté.', 
                'classe' => 'error'
            ],
            "Nomenclature grave" => [
                'txt' => 'Le nom de la colonne commence par un chiffre.', 
                'classe' => 'error'
            ],
            "Nomenclature mineure" => [
                'txt' => 'Le nom de la colonne contient des chiffres ou des tirets.', 
                'classe' => 'warning' 
            ],
            "Auto-incrémentation manquante" => [
                'txt' => 'L\'auto-incrémentation est absente.', 
                'classe' => 'warning' 
            ],
            "Casse mixte table" => [
                'txt' => 'Le nom de la table contient un mélange de majuscules et minuscules.', 
                'classe' => 'error' 
            ],
            "PK numérique non auto-incrémentée" => [
                'classe' => 'warning', 
                'txt'    => 'L\'auto-incrémentation est absente.'
            ],
        ];
    }

    /**
     * Retourne l'abréviation textuelle (code court) associée à chaque type d'erreur.
     * * Fournit le libellé compact destiné aux badges condensés de la barre latérale de l'IHM.
     * * @return array Tableau associatif faisant correspondre l'erreur longue à son étiquette courte.
     */
    public static function getMiniBadges(): array
    {
        return [
            "PK manquante" => "PK",
            "Auto-incrémentation manquante" => "AUTO",
            "Casse mixte" => "CASSE",
            "Nomenclature grave" => "NOM", 
            "Nomenclature mineure" => "NOM",
            "Casse mixte table" => "CASSE",            
        ];
    }
    
    /**
     * Structure et catégorise les privilèges SQL natifs selon le type de SGBD.
     * * Répartit les chaînes de privilèges en trois sous-groupes fonctionnels distincts 
     * (Données, DDL, Administration) pour guider la matrice de comparaison de l'IHM.
     * * @param string $typeBdd Le type de moteur de base de données ciblé ('pgsql' ou autre).
     * @return array Tableau multidimensionnel contenant les listes de privilèges par bloc d'IHM.
     */
    public static function getDictionnaireCategoriesDroits(string $typeBdd = 'mariadb'): array
    {
        if ($typeBdd === 'pgsql') {
            // Par défaut : PostgreSQL
            return [
                'Données & Objets' => ['SELECT', 'INSERT', 'UPDATE', 'DELETE'],
                'Structure (DDL)'  => ['TRUNCATE', 'REFERENCES', 'TRIGGER'],
                'Administration'   => ['MAINTAIN', 'GRANT OPTION'] 
            ];
        }
        

        // Par défaut : MariaDB / MySQL
        return [
            'Données & Objets' => ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'EXECUTE', 'SHOW VIEW'],
            'Structure (DDL)'  => ['CREATE', 'ALTER', 'REFERENCES', 'INDEX', 'CREATE VIEW', 'CREATE ROUTINE', 'ALTER ROUTINE', 'EVENT', 'DROP', 'TRIGGER'],
            'Administration'   => ['GRANT OPTION', 'CREATE TEMPORARY TABLES', 'LOCK TABLES']
        ];
    }
}