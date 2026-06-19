<?php

namespace App\VerifBdd\Service;

/**
 * Classe ValidateurAuditMariadb
 * * Spécialisation du validateur pour les moteurs MariaDB et MySQL.
 * Hérite de ValidateurBase pour implémenter le contrôle de conformité des clés primaires 
 * selon le dictionnaire de données information_schema propre à ce SGBD.
 */
class ValidateurAuditMariadb extends ValidateurBase {

    /**
     * Analyse la présence d'une contrainte de clé primaire au sein de la table MariaDB.
     * * Scanne les colonnes et valide l'intégrité relationnelle en vérifiant le drapeau 'est_vraie_pk'. 
     * Enregistre une erreur critique de niveau 2 si aucune clé primaire n'est configurée.
     * * @param array &$colonnes Les métadonnées descriptives des colonnes (modifiées par référence).
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return string Le code d'évaluation final de l'intégrité relationnelle ('OK', 'Erreur').
     */
    protected function evaluerClePrimaire(array &$colonnes, array &$erreurs, int &$niveau_alerte): string {
        $statutGlobal = 'Erreur';
        
        foreach ($colonnes as &$col) {
            $col['est_pk'] = ''; 
            if (isset($col['est_vraie_pk']) && $col['est_vraie_pk'] === 'OUI') {
                $col['est_pk'] = 'OUI';
                $statutGlobal = 'OK'; 
            }
        }
        
        if ($statutGlobal === 'Erreur') {
            $this->ajouterErreur($erreurs, $niveau_alerte, "PK manquante", 2);
        }
        
        return $statutGlobal;
    }
}