<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\models\Disponibilite;
use Bungalows\models\ReservationModel;
use PDO;

final class DisponibiliteController
{
    public function __construct(private PDO $db) {}

    /** Contrôle la demande (R1, R3, R4), puis la disponibilité (R2) seulement si la demande est valide. */
    public function verifier(array $saisie, string $jour): array
    {
        $erreurs = array_values((new ReservationModel($this->db))->valider($saisie, $jour));

        if (!$erreurs && !(new Disponibilite($this->db))
            ->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Bungalow occupé ou fermé sur au moins une nuit de ce séjour.';
        }

        return [
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $erreurs ? [] : [['Disponibilité', 'Demande acceptable : bungalow libre']],
                'reservable' => false,
            ],
        ];
    }
}
