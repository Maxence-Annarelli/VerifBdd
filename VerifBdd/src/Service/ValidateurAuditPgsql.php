<?php

namespace App\VerifBdd\Service;

/**
 * Classe ValidateurAuditPgsql
 * * Spécialisation du validateur pour le moteur PostgreSQL.
 * Hérite de ValidateurBase pour implémenter l'analyse de conformité des clés primaires,
 * la détection de l'auto-incrément et la validation stricte de la casse minuscule.
 */
class ValidateurAuditPgsql extends ValidateurBase {

    /**
     * Évalue la présence de la clé primaire et son couplage avec une séquence (auto-incrément).
     * * Parcourt les colonnes pour identifier la clé primaire réelle. Si l'auto-incrément (nextval) 
     * est absent sur cette clé, le statut passe en avertissement. Sans clé, le statut reste en erreur.
     * * @param array &$colonnes Les métadonnées descriptives des colonnes (modifiées par référence).
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return string Le code d'évaluation final de l'intégrité relationnelle ('OK', 'Avertissement', 'Erreur').
     */
    protected function evaluerClePrimaire(array &$colonnes, array &$erreurs, int &$niveau_alerte): string {
        $statutGlobal = 'Erreur';
        
        foreach ($colonnes as &$col) {
            $col['est_pk'] = ''; 
            if (isset($col['est_vraie_pk']) && $col['est_vraie_pk'] === 'OUI') {
                $col['est_pk'] = 'OUI';
                $statutGlobal = ($col['est_auto_inc'] === 'OUI') ? 'OK' : 'Avertissement';
            }
        }
        
        if ($statutGlobal === 'Erreur') {
            $this->ajouterErreur($erreurs, $niveau_alerte, "PK manquante", 2);
        } elseif ($statutGlobal === 'Avertissement') {
            $this->ajouterErreur($erreurs, $niveau_alerte, "Auto-incrémentation manquante", 1);
        }
        
        return $statutGlobal;
    }

    /**
     * Valide la nomenclature du nom de la table vis-à-vis des exigences de PostgreSQL.
     * * Détecte l'usage simultané de minuscules et de majuscules (casse mixte), ce qui 
     * nécessite l'usage contraignant de guillemets dans les requêtes natives PostgreSQL.
     * * @param string $nomTable Le nom textuel de la table à analyser.
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return bool True si une anomalie de casse est détectée, False dans le cas contraire.
     */
    protected function evaluerNomTable(string $nomTable, array &$erreurs, int &$niveau_alerte): bool {
        if (preg_match('/[a-z]/', $nomTable) && preg_match('/[A-Z]/', $nomTable)) {
            $this->ajouterErreur($erreurs, $niveau_alerte, "Casse mixte table", 2);
            return true;
        }
        return false;
    }

    /**
     * Inspecte la casse d'une colonne spécifique selon les standards de PostgreSQL.
     * * Lève une erreur critique de niveau 2 si la colonne comporte une casse mixte, 
     * condition provoquant des crashs applicatifs fréquents lors de requêtes non échappées.
     * * @param string $nom Le nom de la colonne inspectée.
     * @param array &$col Les propriétés de la colonne en cours d'analyse (modifiées par référence).
     * @param array &$erreurs Liste de stockage des anomalies (modifiée par référence).
     * @param int &$niveau_alerte Indicateur du niveau de gravité maximum (modifié par référence).
     * @return void
     */
    protected function verifierSpecifiqueColonne(string $nom, array &$col, array &$erreurs, int &$niveau_alerte): void {
        if (preg_match('/[a-z]/', $nom) && preg_match('/[A-Z]/', $nom)) {
            $col['erreur_casse'] = true;
            $this->ajouterErreur($erreurs, $niveau_alerte, "Casse mixte", 2);
        }
    }
}