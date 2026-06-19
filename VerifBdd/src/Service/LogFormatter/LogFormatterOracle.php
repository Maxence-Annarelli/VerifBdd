<?php

namespace App\VerifBdd\Service\LogFormatter; 

/**
 * Classe LogFormatterOracle
 * * Formate le flux d'alertes extrait de la vue de diagnostic (v$diag_alert_ext) d'Oracle.
 * Construit un livrable textuel structuré, aligné et épuré de ses caractères de rupture.
 * Assure la lisibilité des anomalies d'infrastructure du serveur Oracle.
 */
class LogFormatterOracle {
    
    /**
     * Transforme le tableau d'événements d'Oracle en un fichier log à colonnes fixes.
     * * Nettoie les caractères d'échappement et retours à la ligne internes du message d'Oracle.
     * Applique un traitement par espacement fixe (str_pad) pour conserver l'alignement vertical.
     * Encapsule le flux textuel complet dans une structure d'exportation standardisée.
     * * @param array $donneesBrutes Liste d'événements système extraite de la base Oracle.
     * @param string $nomFichier Nom de référence hérité pour la gestion de l'export.
     * @return array Métadonnées et contenu textuel brut du rapport d'alerte ('type', 'nom', 'contenu').
     */
    public function formater($donneesBrutes, string $nomFichier): array {
        $contenu = "=== LOGS SYSTÈME ORACLE (500 derniers événements) ===\n";
        $contenu .= str_pad("DATE", 22). " | MESSAGE\n";
        $contenu .= str_repeat("-", 100). "\n";

        foreach ($donneesBrutes as $ligne) {
            $date = $ligne['date_log'] ?? 'Date inconnue';
            $message = $ligne['message_log'] ?? 'Aucun message';
            
            // Astuce : on nettoie les retours à la ligne internes d'Oracle pour 
            // que ça ne casse pas l'alignement de notre fichier texte
            $messageNettoye = str_replace(["\r", "\n"], " ", $message);
            $contenu .= str_pad($date, 22) . " | " . $messageNettoye . "\n";
        }

        return [
            'type'    => 'text/plain',
            'nom'     => 'alert_oracle_' . date('Ymd_His') . '.log', 
            'contenu' => $contenu
        ];
    }
}