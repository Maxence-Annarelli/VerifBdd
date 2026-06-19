<?php

namespace App\VerifBdd\Service;

use App\VerifBdd\Config\UiConfig;

/**
 * Classe GestionnaireDroits
 * * Service chargé de récupérer, filtrer et structurer les droits d'accès des utilisateurs.
 * Sépare la logique d'affichage entre les profils administrateurs (vue globale de l'instance) 
 * et les utilisateurs lambda (vue restreinte à leurs propres autorisations de connexion).
 */
class GestionnaireDroits {

    /**
     * Orchestre la récupération, le classement et la structuration des droits d'un utilisateur.
     * * Vérifie le rôle du modèle, configure la session et indexe les privilèges.
     * Pour un administrateur, regroupe les droits par table pour chaque utilisateur de la liste.
     * Pour un utilisateur restreint, renvoie uniquement ses autorisations personnelles.
     * * @param object $modele Instance du modèle d'audit spécifique au SGBD connecté.
     * @return array Structure de données qualifiée (statut, titre, liste des droits formatés).
     */
    public static function preparer($modele): array {
        // --- 1. CAS ADMINISTRATEUR ---
        if ($modele->estAdministrateur()) {
            $_SESSION['est_admin'] = true;
            $listeUtilisateurs = $modele->recupererDroitsTousUtilisateurs();
            $tousLesPrivileges = $modele->recupererTousPrivilegesDetails();

            // Indexation rapide des privilèges par utilisateur
            $privilegesTries = [];
            foreach ($tousLesPrivileges as $ligne) {
                $privilegesTries[$ligne['utilisateur']][] = $ligne;
            }

            foreach ($listeUtilisateurs as &$utilisateur) {
                $utilisateur['est_super'] = (bool)$utilisateur['est_admin'];
                $droits = $privilegesTries[$utilisateur['utilisateur']] ?? [];
                $utilisateur['details'] = self::grouperParTable($droits);
            }

            return [
                'statut' => 'admin',
                'titre'  => 'Gestion globale des accès (Vue Administrateur)',
                'liste'  => $listeUtilisateurs
            ];
        } 

        // --- 2. CAS UTILISATEUR LAMBDA ---
        $_SESSION['est_admin'] = false;
        $droits = $modele->recupererDroitsUtilisateurCourant();

        return [
            'statut' => 'lambda', 
            'titre'  => 'Mes autorisations (Vue Utilisateur)', 
            'liste'  => self::grouperParTable($droits)
        ];
    }

    /**
     * Regroupe un tableau de privilèges SQL à structure "plate" par entité de table.
     * * Parcourt les lignes brutes pour fusionner les différents privilèges d'un même objet.
     * Utilise une clé composite 'schéma_table' pour indexer le tableau associatif temporaire.
     * Invoque ensuite le calcul matriciel des catégories de droits pour chaque entité regroupée.
     * * @param array $lignesBrutes Liste brute des privilèges retournée par le modèle d'audit.
     * @return array Tableau indexé d'objets de tables contenant leurs listes de privilèges unifiées.
     */
    private static function grouperParTable(array $lignesBrutes): array {
        $tables = [];
        $typeBdd = $_SESSION['type_bdd'] ?? 'pgsql';
        
        foreach ($lignesBrutes as $ligne) {
            $idTable = $ligne['table_schema'] . '_' . $ligne['table_name'];
            
            if (!isset($tables[$idTable])) {
                $tables[$idTable] = [
                    'table_schema' => $ligne['table_schema'], 
                    'table_name'   => $ligne['table_name'], 
                    'privileges'   => []
                ];
            }
            $tables[$idTable]['privileges'][] = $ligne['privilege_type'];
        }

        // Calcul des catégories pour chaque table regroupée
        foreach ($tables as &$t) {
            $t['categories_droits'] = self::calculerCategories($t['privileges'], $typeBdd);
        }
        
        return array_values($tables);
    }

    /**
     * Compare les privilèges possédés aux droits théoriques du dictionnaire de configuration.
     * * Applique un traitement par intersection et différence de tableaux (array_intersect/array_diff).
     * Permet de générer l'état des droits possédés et manquants pour chaque bloc logique d'IHM.
     * Gère une exception d'affichage pour Oracle en encapsulant l'ensemble des rôles actifs détectés.
     * * @param array $privilegesBruts Liste des privilèges textuels affectés à l'objet.
     * @param string $typeBdd Type du moteur de base de données (pgsql, mariadb, oracle).
     * @return array Matrice de sous-tableaux catégorisés (total, possédés, manquants, listes associées).
     */
    private static function calculerCategories(array $privilegesBruts, string $typeBdd): array {
        $privileges = array_map('strtoupper', $privilegesBruts);
        
        if ($typeBdd === 'oracle') {
            return [
                'Rôles actifs' => [
                    'total' => count($privileges),
                    'possedes_count' => count($privileges),
                    'possedes_liste' => $privileges,
                    'manquants_liste' => []
                ]
            ];
        }

        $categories = UiConfig::getDictionnaireCategoriesDroits($typeBdd);
        $affichage = [];

        foreach ($categories as $nomCat => $droitsPossibles) {
            $possedes = array_intersect($droitsPossibles, $privileges);
            $manquants = array_diff($droitsPossibles, $privileges);

            $affichage[$nomCat] = [
                'total'           => count($droitsPossibles),
                'possedes_count'  => count($possedes),
                'possedes_liste'  => array_values($possedes),
                'manquants_liste' => array_values($manquants)
            ];
        }
        return $affichage;
    }
}