<?php

namespace App\VerifBdd\Utils;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * Classe Logger
 * * Centralise et automatise la journalisation des événements de l'application.
 * Prend en charge le filtrage par niveau de sévérité,
 * la détection de l'adresse IP cliente, ainsi que la rotation (logrotate maison)
 * et le cloisonnement des fichiers de logs à un maximum de 10 fichiers de 500 Ko.
 */
class Logger {
    
    /**
     * @var bool Commutateur de mode d'exécution.
     * True active la journalisation complète (INFO, WARN, ERR).
     * False limite l'écriture aux anomalies (WARN, ERR) pour la production.
     */
    public static $modeDebug = true;

    /**
     * Génère et inscrit une ligne d'audit contextualisée dans un fichier log quotidien.
     * * Cette méthode applique les règles de filtrage selon le mode debug actif. Elle assemble
     * une chaîne intégrant l'horodatage au fuseau de Paris, le niveau de log, l'IP cliente,
     * le contexte appelant et le message d'erreur. Elle assure également la création dynamique
     * du répertoire de destination, la rotation du fichier si son poids excède 500 Ko,
     * ainsi que la purge automatique du fichier le plus ancien si le quota de 10 logs est dépassé.
     * * @param string $niveau Niveau de sévérité de l'événement ('INFO', 'WARN', 'ERR').
     * @param string $message Texte descriptif de l'action ou de l'anomalie constatée.
     * @param string $contexte Identifiant de la méthode ou du fichier à l'origine du log.
     * * @return void
     */
    public static function ecrireLog(string $niveau, string $message, string $contexte) {

        // Filtrage des messages d'information en mode de production
        if (self::$modeDebug === false && $niveau === 'INFO') {
            return; 
        }
        
        // 1. Récupère la date et l'heure actuelle sur le fuseau de Paris
        date_default_timezone_set('Europe/Paris');
        $dateActuelle = date('Y-m-d H:i:s');
        
        // 2. Récupère l'adresse IP du client via $_SERVER
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        // 3. Assemble la phrase complète (la variable $ligneDeLog)
        $ligneDeLog = "[$dateActuelle] [$niveau] [$ip] [$contexte] $message" . PHP_EOL;
        
        // 4. Définis le chemin vers le dossier "logs" et le fichier "audit.log"
        $jourActuel = date('Y-m-d');
        $cheminDossier = __DIR__ . '/../../logs';
        $cheminFichier = $cheminDossier . '/audit_' . $jourActuel . '.log';        
        
        // 5. Vérifie si le dossier existe, sinon il le crée
        if(!is_dir($cheminDossier)){
            mkdir($cheminDossier, 0777, true);
        }
        
        // Contrôle de la taille du fichier pour exécution de la rotation
        if(file_exists($cheminFichier)){
            $poids = filesize($cheminFichier);
            if($poids >= 500 * 1024){ 
                $nomArchive = $cheminDossier . '/log_' . date('Y-m-d_H-i-s') . '.log';
                rename($cheminFichier, $nomArchive);
            }
        }    
        
        // 6. Écris la phrase dans le fichier avec la bonne constante pour ne rien effacer
        $ecritureReussie = @file_put_contents($cheminFichier, $ligneDeLog, FILE_APPEND | LOCK_EX); 
        if ($ecritureReussie === false){
            error_log("VerifBdd CRITIQUE : Impossible d'écrire dans le journal d'audit ($cheminFichier). Disque plein ou droits manquants ?");
            return;
        } 
        
        // 7. Suppression du fichier le plus vieux lorsqu'ils sont plus de 10
        $listeFichiers = glob($cheminDossier . '/*.log'); 
        
        if(is_array($listeFichiers) && count($listeFichiers) > 10){
            usort($listeFichiers, function($fichierA, $fichierB) {
                return filemtime($fichierA) <=> filemtime($fichierB);
            });
            $fichierVieux = $listeFichiers[0];
            unlink($fichierVieux);
        }
    }
}