<?php

namespace App\VerifBdd\Service;

/**
 * Classe de base abstraite pour la validation des tables.
 * Elle définit le squelette de l'algorithme d'analyse et délègue les spécificités aux classes enfants.
 */
abstract class ValidateurBase implements ValidateurAuditInterface {

    /**
     * Point d'entrée principal pour l'analyse d'une table.
     * Orchestre les différentes étapes de validation (Clé primaire, Nom, Colonnes).
     *
     * @param string $nomTable Le nom de la table à analyser.
     * @param array $colonnes Les métadonnées brutes des colonnes.
     * @return array Le bilan standardisé de l'analyse, prêt pour l'affichage.
     */
    public function analyserTable(string $nomTable, array $colonnes): array {
        $erreurs = [];
        $niveau_alerte = 0;

        $statutPk = $this->evaluerClePrimaire($colonnes, $erreurs, $niveau_alerte);
        $erreurCasseTable = $this->evaluerNomTable($nomTable, $erreurs, $niveau_alerte);
        $this->evaluerColonnes($colonnes, $erreurs, $niveau_alerte);

        return [
            'colonnes'        => $colonnes,
            'statut_table_pk' => $statutPk,
            'statut_casse'    => $erreurCasseTable ? 'PAS OK' : 'OK',
            'est_valide'      => ($niveau_alerte === 0),
            'erreurs'         => $erreurs,
            'niveau_alerte'   => $niveau_alerte
        ];
		
		
    }

    /**
     * Centralise l'ajout d'une erreur au bilan global.
     * Met à jour automatiquement le niveau de gravité le plus élevé rencontré.
     * * @param array &$erreurs Liste des erreurs accumulées (modifiée par référence).
     * @param int &$niveau_alerte Niveau de gravité maximum atteint.
     * @param string $message Libellé de l'erreur métier à ajouter.
     * @param int $gravite Poids de l'erreur (1 = Avertissement, 2 = Critique).
     */
    protected function ajouterErreur(array &$erreurs, int &$niveau_alerte, string $message, int $gravite): void {
        if (!in_array($message, $erreurs)) {
            $erreurs[] = $message;
        }
        $niveau_alerte = max($niveau_alerte, $gravite);
    }

    /**
     * Parcourt chaque colonne pour appliquer les règles de nomenclature universelles.
     * Déclenche ensuite le "hook" (point d'accroche) pour les vérifications spécifiques au SGBD.
     */
    private function evaluerColonnes(array &$colonnes, array &$erreurs, int &$niveau_alerte): void {
        foreach ($colonnes as &$col) {
            $nom = $col['column_name'];
            $col['statut_nom'] = 'OK';
            $col['erreur_casse'] = false;

            // Règles de base applicables à tous les moteurs de base de données
            if (preg_match('/^[0-9]/', $nom)) {
                $col['statut_nom'] = 'Erreur';
                $this->ajouterErreur($erreurs, $niveau_alerte, "Nomenclature grave", 2);
            } 
			elseif (preg_match('/[0-9\-]/', $nom)) {
                $col['statut_nom'] = 'Avertissement';
                $this->ajouterErreur($erreurs, $niveau_alerte, "Nomenclature mineure", 1);
            }

            // Délégation à l'enfant pour d'éventuelles règles supplémentaires
            $this->verifierSpecifiqueColonne($nom, $col, $erreurs, $niveau_alerte);
        }
        unset($col); // Sécurité : casse la référence après le foreach
    }

    // ====================================================================================
    // CONTRAT/POINTS D'EXTENSION (HOOKS) POUR LES CLASSES ENFANTS
    // ====================================================================================

    /**
     * Détermine la validité de la clé primaire.
     * Méthode abstraite : Chaque SGBD gérant les PK différemment, l'implémentation est obligatoire.
     *
     * @return string Le statut final de la PK (ex: 'OK', 'Erreur', 'Avertissement').
     */
    abstract protected function evaluerClePrimaire(array &$colonnes, array &$erreurs, int &$niveau_alerte): string;

    /**
     * Vérifie la validité du nom de la table (ex: détection de la casse).
     * Point d'extension optionnel. Par défaut, le nom est considéré comme valide.
     *
     * @return bool True si une erreur critique est détectée sur le nom, False sinon.
     */
    protected function evaluerNomTable(string $nomTable, array &$erreurs, int &$niveau_alerte): bool {
        return false; 
    }

    /**
     * Applique des règles de validation uniques à un SGBD sur une colonne précise.
     * Point d'extension optionnel.
     */
    protected function verifierSpecifiqueColonne(string $nom, array &$col, array &$erreurs, int &$niveau_alerte): void {
        // Aucune règle spécifique par défaut
    }
}