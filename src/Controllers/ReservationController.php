<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Dates;
use Bungalows\models\Disponibilite;
use Bungalows\models\ReservationModel;
use Bungalows\models\RemiseModel;
use PDO;

final class ReservationController
{
    public function __construct(private PDO $db) {}

    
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
                'lignes' => $erreurs ? [] : $this->lignesDevis($saisie),
                'reservable' => false,
            ],
        ];
    }

    private function lignesDevis(array $saisie): array
    {
        $nbNuits = count(Dates::nuits($saisie['arrivee'], $saisie['depart']));
        $pourcentage = (new RemiseModel($this->db))->pourcentageLongueDuree($nbNuits);

        return [
            ['Disponibilité', 'Demande acceptable : bungalow libre'],
            ['Nombre de nuits', (string) $nbNuits],
            ['Remise', $pourcentage > 0 ? "longue durée $pourcentage %" : 'aucune'],
        ];
    }
}
