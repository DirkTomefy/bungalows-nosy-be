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
                'lignes' => $erreurs ? [] : $this->lignesDevis($saisie, $jour),
                'reservable' => false,
            ],
        ];
    }

    private function lignesDevis(array $saisie, string $jour): array
    {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $nbNuits = count($nuits);
        $remises = new RemiseModel($this->db);
        $pourcentage = $remises->pourcentageLongueDuree($nbNuits);
        $hauteSaison = $remises->contientHauteSaison($nuits);
        $termines = (new ReservationModel($this->db))->sejoursTermines($saisie['email'], $jour);
        $fidelite = $remises->pourcentageFidelite($termines, $hauteSaison);

        return [
            ['Disponibilité', 'Demande acceptable : bungalow libre'],
            ['Nombre de nuits', (string) $nbNuits],
            ['Remise', $pourcentage > 0 ? "longue durée $pourcentage %" : 'aucune'],
            ['Séjours terminés du client', (string) $termines],
            ['Remise de fidélité', $hauteSaison ? 'non applicable (haute saison)' : ($fidelite > 0 ? "$fidelite %" : 'aucune')],
        ];
    }
}
