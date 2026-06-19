<?php

namespace App\VerifBdd\Factory;
use App\VerifBdd\Modele\ModeleAuditPgsql;
use App\VerifBdd\Modele\ModeleAuditMariadb;
use App\VerifBdd\Modele\ModeleAuditOracle;
use App\VerifBdd\Service\ValidateurAuditPgsql;
use App\VerifBdd\Service\ValidateurAuditMariadb;
use App\VerifBdd\Service\ValidateurAuditOracle;
use App\VerifBdd\Service\LogFormatter\LogFormatterPgsql;
use App\VerifBdd\Service\LogFormatter\LogFormatterMariadb;
use App\VerifBdd\Service\LogFormatter\LogFormatterOracle;

/**
 * Classe AuditFactory
 * * Implémente le design pattern Simple Factory (Fabrique).
 * Centralise l'instanciation des composants applicatifs et découple le contrôleur en 
 * fabriquant à la volée le triplet d'objets (Modèle, Validateur, Formateur) requis pour un SGBD.
 */
class AuditFactory {
    
    /**
     * Instancie et retourne les composants logiciels spécifiques au moteur de base de données choisi.
     * * Évalue le type de SGBD via une structure de contrôle switch et assemble un tableau 
     * associatif contenant des instances de classes spécialisées et polymorphes propres au moteur.
     * @param string $typeBdd Le jeton d'identification du SGBD ciblé ('pgsql', 'mariadb', 'oracle').
     * @return array Tableau associatif indexé par les composants ('modele', 'validateur', 'formateur').
     */
    public static function creer(string $typeBdd): array {
        switch ($typeBdd) {
            case 'pgsql':
                return [
                    'modele'    => new ModeleAuditPgsql(),
                    'validateur'=> new ValidateurAuditPgsql(),
                    'formateur' => new LogFormatterPgsql() 
                ];
            case 'mariadb':
                return [
                    'modele'    => new ModeleAuditMariadb(),
                    'validateur'=> new ValidateurAuditMariadb(),
                    'formateur' => new LogFormatterMariadb()
                ];
            case 'oracle':           
                return [
                    'modele' => new ModeleAuditOracle(),
                    'validateur' => new ValidateurAuditOracle(),
                    'formateur' => new LogFormatterOracle
                ];
        }
    }
}