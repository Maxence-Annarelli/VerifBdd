<?php
namespace App\VerifBdd\Service\LogFormatter;

/**
 * Classe LogFormatterMariadb
 * * Formate les logs de type table (mysql.general_log) extraits d'un SGBD MariaDB ou MySQL.
 * Structure l'historique d'activité sous forme d'un fichier plat standardisé (.log).
 * Implémente l'interface LogFormatter pour s'intégrer au workflow de téléchargement.
 */
class LogFormatterMariadb implements LogFormatter {

    /**
     * Transforme les données d'audit brutes de MariaDB en un flux textuel formaté.
     * * Linéarise l'argument de la requête avec une expression régulière (suppression des sauts de ligne).
     * Formate chaque ligne d'activité via un masque d'alignement fixe (sprintf) incluant heure et type.
     * Génère un nom de fichier horodaté à la minute près pour l'exportation finale.
     * * @param array $donnees Lignes de logs brutes extraites de la table de traçabilité MariaDB.
     * @param string $nomFichier Paramètre hérité facultatif décrivant le nom du fichier d'origine.
     * @return array Métadonnées et contenu du fichier généré ('nom', 'type', 'contenu').
     */
    public function formater($donnees, string $nomFichier = ''): array {
        $contenu = "=== LOGS MARIADB/MYSQL ===\n";
        $contenu .= "Généré le : " . date('Y-m-d H:i') . "\n" . str_repeat("-", 80) . "\n";

        foreach ($donnees as $l) {
            $req = trim(preg_replace('/\s+/', ' ', $l['argument']));
            $contenu .= sprintf("[%s] | %-15s | %s\n", 
                $l['event_time'], 
                $l['command_type'], 
                $req
            );
        }

        return [
            'nom'     => "audit_mariadb_" . date('Ymd_Hi') . ".log",
            'type'    => 'text/plain',
            'contenu' => $contenu
        ];
    }
}