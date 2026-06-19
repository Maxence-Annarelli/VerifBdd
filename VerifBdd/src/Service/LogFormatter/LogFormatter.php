<?php

namespace App\VerifBdd\Service\LogFormatter;

/**
 * Interface LogFormatter
 * C'est le contrat que tous les formateurs de logs doivent respecter.
 */
interface LogFormatter {
    /**
     * @param mixed $donnees Les données brutes issues du modèle
     * @param string $nomFichier Le nom du fichier (optionnel)
     * @return array Un tableau structuré ['nom', 'type', 'contenu']
     */
    public function formater($donnees, string $nomFichier = ''): array;
}