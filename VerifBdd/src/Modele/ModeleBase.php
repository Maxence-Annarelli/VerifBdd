<?php

namespace App\VerifBdd\Modele;

use App\VerifBdd\Lib\ConnexionBaseDeDonnees;
use PDO;
use App\VerifBdd\Utils\Logger;

/**
 * Classe Abstraite ModeleBase
 * 
 * Composant central du niveau Modèle de l'architecture MVC. Cette classe sert de
 * parente unique pour l'ensemble des modèles d'audit spécifiques aux SGBD. 
 * Elle centralise l'accès à l'instance PDO et encapsule l'exécution des requêtes 
 * préparées afin d'éviter la duplication de code et d'unifier le traitement des erreurs SQL.
 */
abstract class ModeleBase {
    
    /**
     * Exécute une requête SQL préparée de manière générique et sécurisée.
     * 
     * Cette méthode récupère l'instance PDO via le Singleton de connexion, prépare la 
     * requête transmise pour contrer les risques d'injections SQL, lie les paramètres 
     * et extrait le jeu de résultats selon le mode de récupération spécifié.
     * En cas d'échec d'exécution (PDOException), la méthode intercepte l'anomalie, 
     * procède à un nettoyage de la chaîne SQL et à la sérialisation des paramètres pour 
     * consigner un log d'erreur complet, puis lève une exception générique afin de ne 
     * pas exposer la structure des tables en production.
     * 
     * @param string $sql La requête SQL ou l'instruction préparée à exécuter.
     * @param array $parametres Tableau associatif des paramètres à lier à la requête (ex: ['schema' => 'public']).
     * @param int $fetchMode Constante de mode de récupération PDO (Par défaut : PDO::FETCH_ASSOC).
     * 
     * @return array Tableau contenant les lignes de résultats extraites de la base de données.
     * @throws \Exception Si une anomalie de connectivité ou de syntaxe SQL survient lors du traitement.
     */
    protected function executerRequete(string $sql, array $parametres = [], int $fetchMode = PDO::FETCH_ASSOC): array { 
        try {
            $pdo = ConnexionBaseDeDonnees::getPdo();
            $stmt = $pdo->prepare($sql);
            $stmt->execute($parametres);
            return $stmt->fetchAll($fetchMode);
            
        } catch (\PDOException $e) {
            // Suppression des sauts de ligne et espaces multiples pour linéariser le message dans le fichier de log
            $requetePropre = preg_replace('/\s+/', ' ', $sql);
            
            // Sérialisation textuelle des paramètres injectés pour faciliter le diagnostic technique
            $parametresTexte = json_encode($parametres);
            
            // Construction de la chaîne de traçabilité technique détaillée
            $messageLog = "Crash SQL : " . $e->getMessage() . " | REQUÊTE : $requetePropre | PARAMS : $parametresTexte";
            
            // Journalisation de l'erreur d'exécution dans les fichiers de logs applicatifs
            Logger::ecrireLog('ERR', $messageLog, 'ModeleBase');
            
            // Masquage de l'erreur technique brute par une exception métier pour le contrôleur et l'IHM
            throw new \Exception("Erreur lors de l'accès aux données. Les détails ont été consignés dans le journal système.");
        }
    }
}