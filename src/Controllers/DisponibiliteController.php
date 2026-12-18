<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\models\Disponibilite;
use PDO;

final class DisponibiliteController
{
    public function __construct(private PDO $db) {}

    
    public function verifier(array $saisie): array
    {
        $libre = (new Disponibilite($this->db))
            ->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']);

        return [
            'saisie' => $saisie,
            'resultat' => $libre
                ? ['erreurs' => [], 'lignes' => [['Disponibilité', 'Demande acceptable : bungalow libre']], 'reservable' => false]
                : ['erreurs' => ['Bungalow occupé ou fermé sur au moins une nuit de ce séjour.'], 'reservable' => false],
        ];
    }
}
