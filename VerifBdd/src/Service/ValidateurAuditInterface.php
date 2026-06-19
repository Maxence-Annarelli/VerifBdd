<?php

namespace App\VerifBdd\Service;
/**
 * Interface ValidateurAuditInterface
 * * Impose la foncton analyserTable a toutes les classes implémentant cette interface
 */
interface ValidateurAuditInterface {
    public function analyserTable(string $nomTable, array $colonnes): array;
}