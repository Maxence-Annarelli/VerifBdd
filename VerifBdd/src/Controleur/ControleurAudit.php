<?php

namespace App\VerifBdd\Controleur;

use App\VerifBdd\Factory\AuditFactory;
use App\VerifBdd\Utils\Logger;
use App\VerifBdd\Config\UiConfig;
use App\VerifBdd\Service\GestionnaireDroits;
use App\VerifBdd\Utils\AnalyserErreur;


class ControleurAudit {
    
    /****************************************************************************************************
     * METHODE : afficherAuditComplet
     * --------------------------------------------------------------------------------------------------
     * Orchestre l'analyse globale d'un schéma et génère le tableau de bord.
     ****************************************************************************************************/
    public static function afficherAuditComplet() {
        try {
            $schema = $_SESSION['schema'] ?? 'public';
            $typeBdd = $_SESSION['type_bdd'] ?? 'pgsql';
            
            // 1. Initialisation des outils (Factory / Modèle / Validateur)
            $outils = AuditFactory::creer($typeBdd);
            $modele = $outils['modele'];
            $validateur = $outils['validateur'];

            // 2. Récupération et analyse des tables
            $tables = $modele->recupererListeTables($schema);
            $schemasAccessibles = $modele->recupererSchemasAccessibles();
            
            $resultats = [];
            $comptage = [0 => 0, 1 => 0, 2 => 0];
            $statsGraphique = [];
            $totalOccurrences = 0;
            $totalCritiquesPourBouton = 0;
            $configErreurs = UiConfig::getMessagesDetailles(); 
            
            foreach ($tables as $nomTable) {
                $colonnes = $modele->recupererStructureTable($nomTable, $schema);
                $bilanTable = $validateur->analyserTable($nomTable, $colonnes);
                
                $resultats[$nomTable] = $bilanTable;
                $comptage[$bilanTable['niveau_alerte']]++;

                foreach ($bilanTable['erreurs'] as $erreur) {
                    if (!isset($statsGraphique[$erreur])) {
                        $statsGraphique[$erreur] = ['n1' => 0, 'n2' => 0];
                    }
                    
                    $estUnWarning = isset($configErreurs[$erreur]) && $configErreurs[$erreur]['classe'] === 'warning';
                    
                    if ($estUnWarning) {
                        $statsGraphique[$erreur]['n1']++; 
                    } else {
                        $statsGraphique[$erreur]['n2']++;
                        $totalCritiquesPourBouton++; 
                    }
                    $totalOccurrences++;
                }
            }

            // 3. Préparation des statistiques et tris pour la vue
            $bilanGlobal = [
                'total' => count($resultats),
                'ok'    => $comptage[0],
                'warn'  => $comptage[1],
                'err'   => $comptage[2],
                'score' => count($resultats) > 0 ? round(($comptage[0] / count($resultats)) * 100) : 0
            ];
            
            uasort($resultats, function($a, $b) {
                return $b['niveau_alerte'] <=> $a['niveau_alerte'];
            });
            
            uasort($statsGraphique, function($a, $b) {
                return ($b['n1'] + $b['n2']) <=> ($a['n1'] + $a['n2']);
            });

            $statsChart = [
                'labels'    => array_keys($statsGraphique),
                'n1'        => array_column($statsGraphique, 'n1'),
                'n2'        => array_column($statsGraphique, 'n2'),
                'total'     => $totalOccurrences,
                'critiques' => $totalCritiquesPourBouton
            ];
                    
            // --- 4. GESTION DES DROITS ET DES LOGS ---
            $donneesDroits = GestionnaireDroits::preparer($modele);
            
            // On initialise des variables propres et vides par défaut pour la vue
            $logsAppli = [];
            $logsPostgre = [];
            $etatLogMariadb = false;
            $etatLogOracle = false;
            
            // LOGIQUE ORACLE EXTRAITE : Appel de la nouvelle fonction isolée
            $sqlOracleData = self::gererTopSqlOracle($typeBdd, $donneesDroits, $modele);
            $topSqlOracle = $sqlOracleData['top_sql'];
            $filtresActifsSql = $sqlOracleData['filtres'];

            if ($donneesDroits['statut'] === 'admin') {
                
                // 1. Les logs de l'application PHP (Universel)
                $fichiers = glob(__DIR__ . '/../../logs/*.log');
                if ($fichiers) {
                    rsort($fichiers); 
                    foreach ($fichiers as $f) {
                        $logsAppli[] = ['name' => basename($f)];
                    }
                }

                // 2. Les logs Système (Séparés proprement selon le moteur)
                if ($typeBdd === 'pgsql') {
                    if ($modele->verifierLoggingCollector()) {
                        $logsPostgre = $modele->recupererListeLogsServeur();
                    }
                } 
                elseif ($typeBdd === 'mariadb') {
                    if ($modele->verifierLogTableActive()) {
                        $etatLogMariadb = true;
                    }
                }
                elseif ($typeBdd === 'oracle') {
                    $etatLogOracle = true;
                }
            }

            // 5. Enregistrement de l'action et appel de la vue
            Logger::ecrireLog('INFO', "Consultation de l'audit complet (Schéma: $schema)", 'afficherAuditComplet');
            require __DIR__ . '/../Vue/audit.php';
            
        } catch (\Exception $e) {
			// Appel de la méthode publique de la classe AnalyserErreur
			$analyse = AnalyserErreur::analyser($e); 
			$erreur_message = $analyse['message'];
			
			if ($analyse['est_gere']) {
                require __DIR__ . '/../Vue/formulaire_connexion.php';
            } else {
                // Erreur technique critique
                require __DIR__ . '/../Vue/erreur.php';
            }
		}
    } 

    /**
     * Centralise la logique de récupération et de filtrage du panneau SQL d'Oracle.
     */
    private static function gererTopSqlOracle(string $typeBdd, array $donneesDroits, $modele): array {
        $resultat = [
            'top_sql' => [],
            'filtres' => [
                'schema'          => 'TOUS', 
                'exclure_systeme' => false, 
                'tri'             => 'total'
            ]
        ];

        if ($typeBdd === 'oracle' && $donneesDroits['statut'] === 'admin') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filtrer_sql'])) {
                $resultat['filtres']['schema'] = $_POST['filtre_schema_sql'] ?? 'TOUS';
                $resultat['filtres']['exclure_systeme'] = isset($_POST['exclure_systeme']); 
                $resultat['filtres']['tri'] = $_POST['tri_sql'] ?? 'total';
            }

            $schemaParam = ($resultat['filtres']['schema'] === 'TOUS') ? null : $resultat['filtres']['schema'];
            
            $resultat['top_sql'] = $modele->recupererTopRequetesSql(
                $schemaParam, 
                $resultat['filtres']['exclure_systeme'],
                $resultat['filtres']['tri']
            );
        }

        return $resultat;
    }
	
	/**
     * Reçoit les filtres via AJAX, exécute la requête SQL et renvoie le HTML du tableau.
     * Cette méthode ne charge PAS l'interface complète.
     */
    public static function rafraichirTableauSqlAjax() {
        try {
            $typeBdd = $_SESSION['type_bdd'] ?? 'pgsql';
            
            if ($typeBdd !== 'oracle') {
                echo '<div class="droits-empty-msg" style="color:#64748b;">Le Top SQL n\'est disponible que pour Oracle.</div>';
                exit;
            }
            
            // 1. Récupération des filtres envoyés par JS via FormData
            $schemaParam = $_POST['filtre_schema_sql'] ?? 'TOUS';
            if ($schemaParam === 'TOUS') $schemaParam = null;
            
            $exclureSysteme = isset($_POST['exclure_systeme']) && $_POST['exclure_systeme'] == '1';
            $tri = $_POST['tri_sql'] ?? 'total';

            // 2. Instanciation du Modèle (juste ce dont on a besoin)
            $outils = AuditFactory::creer($typeBdd);
            $modele = $outils['modele'];

            // 3. Exécution de la requête (On est sûr que c'est le ModeleAuditOracle ici)
            $topSqlOracle = $modele->recupererTopRequetesSql($schemaParam, $exclureSysteme, $tri);

            // 4. On inclut SEULEMENT le morceau de HTML (PHP va l'exécuter et le renvoyer en texte)
            require __DIR__ . '/../Vue/Partials/_tableau_sql_only.php';
            
            exit; //On stoppe l'exécution ici pour ne pas charger le reste de la page

        } catch (\Exception $e) {
            // En cas d'erreur AJAX
            Logger::ecrireLog('ERR', "AJAX non fonctionnel, changement de cible défectueux", 'rafraichirTableauSqlAjax');
            echo '<div class="droits-empty-msg" style="color:red;">Erreur lors du filtrage : ' . htmlspecialchars($e->getMessage()) . '</div>';
            exit;
        }
    }
	
}