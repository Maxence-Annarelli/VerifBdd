<?php

namespace App\VerifBdd\Controleur;

use App\VerifBdd\Factory\AuditFactory;
use App\VerifBdd\Utils\Logger;

/**
 * Classe ControleurExport
 * * Gère l'exportation et le téléchargement des fichiers journaux (logs) du système.
 * Prend en charge la sécurisation des transferts de fichiers applicatifs locaux ainsi 
 * que l'extraction et le formatage à la volée des journaux d'activité des différents SGBD.
 */
class ControleurExport {

    /**
     * Force le téléchargement sécurisé d'un fichier journal applicatif local.
     * * Valide la session et les privilèges d'administration avant d'autoriser le transfert.
     * Applique la fonction 'basename' pour neutraliser les attaques par traversée de répertoire (Path Traversal).
     * Nettoie les tampons de sortie, configure les en-têtes HTTP de transfert et écrit le fichier dans le flux.
     * * @return void
     * @throws \Exception Si la session expire, si l'accès est refusé ou si le fichier demandé est introuvable.
     */
    public static function telechargerLog() {
        try {
            if (empty($_SESSION['hote'])) {
                throw new \Exception("Session expirée. Veuillez vous reconnecter.");
            }
            
            if (empty($_SESSION['est_admin']) || $_SESSION['est_admin'] !== true) {
                throw new \Exception("Alerte de sécurité : Accès non autorisé au téléchargement.");
            }

            $nomFichierBrut = $_POST['log_file'] ?? '';
            $nomFichierSecurise = basename($nomFichierBrut);

            if (!str_ends_with($nomFichierSecurise, '.log')) {
                throw new \Exception("Demande refusée : ce n'est pas un fichier journal (.log).");
            }

            $cheminComplet = __DIR__ . '/../../logs/' . $nomFichierSecurise;
            
            if (!file_exists($cheminComplet)) {
                throw new \Exception("Désolé, ce fichier n'existe plus sur le serveur.");
            }
            
            if (ob_get_level()) {
                ob_end_clean(); 
            }

            header('Content-Description: File Transfer');
            header('Content-Type: text/plain');
            header('Content-Disposition: attachment; filename="' . $nomFichierSecurise . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($cheminComplet));

            Logger::ecrireLog('INFO', "Téléchargement de l'archive : $nomFichierSecurise", 'telechargerLog');
            readfile($cheminComplet);
            exit;

        } catch (\Exception $e) {
            @Logger::ecrireLog('ERR', "Échec téléchargement : " . $e->getMessage(), 'telechargerLog');
            $erreur_message = $e->getMessage();
            require __DIR__ . '/../Vue/erreur.php';
            exit;
        }
    }
    
    /**
     * Génère et lance le téléchargement des journaux d'activité internes du SGBD actif.
     * * Restreint l'accès aux administrateurs et sollicite la Factory pour charger les outils du moteur.
     * Extrait les données brutes du SGBD (PostgreSQL ou MariaDB/Oracle) et invoque le formateur dédié.
     * Envoie le flux textuel structuré généré directement dans les en-têtes de téléchargement HTTP.
     * * @return void
     * @throws \Exception Si l'utilisateur n'est pas administrateur ou si le journal extrait est vide.
     */
    public static function telechargerLogBdd() {
        try {
            if (empty($_SESSION['est_admin'])) throw new \Exception("Accès interdit.");

            $typeBdd = $_SESSION['type_bdd'] ?? 'pgsql';
            $nomFichier = basename($_POST['log_file'] ?? '');

            $outils = AuditFactory::creer($typeBdd);
            $modele = $outils['modele'];
            $formateur = $outils['formateur'];

            if ($typeBdd === 'pgsql') {
                $donneesBrutes = $modele->lireBrutLog($nomFichier);
            } else {
                $donneesBrutes = $modele->extraireLogsServeur();
            }

            if (empty($donneesBrutes)) {
                throw new \Exception("Le journal est vide ou inaccessible.");
            }

            $fichierExport = $formateur->formater($donneesBrutes, $nomFichier);

            header('Content-Type: ' . $fichierExport['type']);
            header('Content-Disposition: attachment; filename="' . $fichierExport['nom'] . '"');
            echo $fichierExport['contenu'];
            exit;
        } 
        catch (\Exception $e) {
            Logger::ecrireLog('ERR', $e->getMessage(), 'telechargerLogBdd');
            $erreur_message = $e->getMessage();
            require __DIR__ . '/../Vue/erreur.php';
        }
    }
}