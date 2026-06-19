<?php

namespace App\VerifBdd\Utils; 

/**
 * Classe AnalyserErreur
 * * Intercepte et normalise les exceptions renvoyées par les différents SGBD.
 * Analyse les messages d'erreurs bruts (Regex) pour traduire les codes natifs (ex: ORA)
 * en libellés clairs pour l'utilisateur tout en neutralisant les sessions compromises.
 */
class AnalyserErreur {
    
    /**
     * Analyse une exception pour déterminer sa nature et formater son message d'IHM.
     * * Détecte les échecs d'authentification (Postgres/MySQL/Oracle) et les interdictions 
     * de connexion directe en compte SYSDBA (Oracle ORA-28009). Si le cas est connu, 
     * il réécrit le message et lève un indicateur de prise en charge pour l'IHM.
     * * @param \Exception $e L'instance de l'exception capturée au niveau du contrôleur.
     * @return array Structure contenant le message traduit, l'état de gestion et le drapeau de rôle.
     */
    public static function analyser( \Exception $e): array {
        $erreur_brute = $e->getMessage();
        $resultat = [
            'message'      => $erreur_brute,
            'demande_role' => false,
            'est_gere'     => false 
        ];

        if (preg_match('/ORA-01017/i', $erreur_brute) || preg_match('/Access denied|password authentication failed|authentification par mot de passe/i', $erreur_brute)) {
            $resultat['message'] = "Accès refusé : Identifiant ou mot de passe incorrect.";
            $resultat['est_gere'] = true; 
            $_SESSION['mdp'] = ''; 
        } 
        elseif (preg_match('/ORA-28009/i', $erreur_brute)) {
            $resultat['message'] = "Impossible de vous connecter en SYS. Veuillez choisir un autre utilisateur/schéma.";
            $resultat['est_gere'] = true; 
            $_SESSION['mdp'] = '';
        }
		//Affichage du détail technique de l'erreur.
        elseif (preg_match('/(ORA-\d{5}:.*?)(?:\n| in \/| \()/', $erreur_brute, $matches)) {
            $resultat['message'] = $matches[1];
        }

        return $resultat;
    }
    
}