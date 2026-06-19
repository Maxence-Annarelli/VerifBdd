<?php

namespace App\VerifBdd\Service;

/**
 * Classe ValidateurAuditOracle
 * * Spécialisation du validateur pour le moteur Oracle.
 * Implémente la validation des structures de clés primaires numériques et impose la 
 * règle d'uniformisation des identifiants systèmes exclusivement en lettres majuscules.
 */
class ValidateurAuditOracle extends ValidateurBase {

    /**
     * Contrôle la validité de la clé primaire et la cinétique de son auto-incrémentation.
     * * Identifie la clé et vérifie si son type est numérique (NUMBER/INT). Si c'est le cas, 
     * l'absence d'auto-incrément natif (Identity Column) déclenche un avertissement de niveau 1.
     * * @param array &$colonnes Les métadonnées descriptives des colonnes (modifiées par référence).
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return string Le code d'évaluation final de l'intégrité relationnelle ('OK', 'Erreur').
     */
    protected function evaluerClePrimaire(array &$colonnes, array &$erreurs, int &$niveau_alerte): string {
        $statutGlobal = 'Erreur';
        
        foreach ($colonnes as &$col) {
            $col['est_pk'] = ''; 
            
            if (isset($col['is_pk']) && $col['is_pk'] > 0) {
                $col['est_pk'] = 'OUI';
                $statutGlobal = 'OK'; 
                
                $type = strtoupper($col['data_type']);
                $estNumerique = (strpos($type, 'NUMBER') !== false || strpos($type, 'INT') !== false);
                
                if ($estNumerique && isset($col['is_auto_inc']) && $col['is_auto_inc'] === 0) {
                    $this->ajouterErreur($erreurs, $niveau_alerte, "PK numérique non auto-incrémentée", 1);
                }
            }
        }
        
        if ($statutGlobal === 'Erreur') {
            $this->ajouterErreur($erreurs, $niveau_alerte, "PK manquante", 2);
        }
        
        return $statutGlobal;
    }

    /**
     * Valide la casse du nom de la table selon les standards stricts d'Oracle.
     * * Émet un avertissement si le nom de la table comporte des caractères minuscules, 
     * la base de données Oracle convertissant et exigeant nativement des structures en majuscules.
     * * @param string $nomTable Le nom textuel de la table à analyser.
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return bool True si une lettre minuscule est détectée, False dans le cas contraire.
     */
    protected function evaluerNomTable(string $nomTable, array &$erreurs, int &$niveau_alerte): bool {
        if (preg_match('/[a-z]/', $nomTable)) {
            $this->ajouterErreur($erreurs, $niveau_alerte, "Casse minuscule (Oracle exige MAJUSCULE)", 1);
            return true;
        }
        return false;
    }

    /**
     * Inspecte la casse d'une colonne spécifique pour valider sa conformité Oracle.
     * * Active le drapeau d'erreur de casse sur la colonne et génère un avertissement de niveau 1 
     * si une lettre minuscule est détectée au sein du nom technique de la colonne.
     * * @param string $nom Le nom de la colonne inspectée.
     * @param array &$col Les propriétés de la colonne en cours d'analyse (modifiées par référence).
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return void
     */
    protected function verifierSpecifiqueColonne(string $nom, array &$col, array &$erreurs, int &$niveau_alerte): void {
        if (preg_match('/[a-z]/', $nom)) {
            $col['erreur_casse'] = true;
            $this->ajouterErreur($erreurs, $niveau_alerte, "Casse minuscule détectée", 1);
        }
    }
}