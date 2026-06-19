<?php
namespace App\VerifBdd\Service\LogFormatter;

/**
 * Classe LogFormatterPgsql
 * Assure la lisibilité et l'accès aux logs POSTGRESQL
 */
class LogFormatterPgsql implements LogFormatter {
    public function formater($donnees, string $nomFichier = ''): array {
        return [
            'nom'     => $nomFichier,
            'type'    => 'text/plain',
            'contenu' => "=== LOGS POSTGRESQL (50 Ko max) ===\n\n" . $donnees
        ];
    }
}