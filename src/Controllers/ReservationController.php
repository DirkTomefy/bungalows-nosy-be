<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Dates;
use Bungalows\models\AcompteModel;
use Bungalows\models\BungalowModel;
use Bungalows\models\Disponibilite;
use Bungalows\models\MajorationModel;
use Bungalows\models\ReservationModel;
use Bungalows\models\RemiseModel;
use Bungalows\models\SejourMinimalModel;
use Bungalows\models\TaxeModel;
use PDO;

final class ReservationController
{
    public function __construct(private PDO $db) {}

    
    public function verifier(array $saisie, string $jour): array
    {
        $erreurs = array_values((new ReservationModel($this->db))->valider($saisie, $jour));

        // R7 et R2 ne sont contrôlés que si la demande est valide (§2.4) ; les deux refus peuvent s'afficher ensemble.
        if (!$erreurs) {
            $minimum = (new SejourMinimalModel($this->db))->nuitsMinimum($saisie['arrivee'], $saisie['depart']);
            if (count(Dates::nuits($saisie['arrivee'], $saisie['depart'])) < $minimum) {
                $erreurs[] = "Séjour minimal : $minimum nuits pour ces dates.";
            }
            if (!(new Disponibilite($this->db))
                ->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
                $erreurs[] = 'Bungalow occupé ou fermé sur au moins une nuit de ce séjour.';
            }
        }

        $devis = $erreurs ? ['lignes' => [], 'detail' => []] : $this->devis($saisie, $jour);

        return [
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $devis['lignes'],
                'detail' => $devis['detail'],
                'reservable' => false,
            ],
        ];
    }

    /** Calcule le devis (R5, R6, R8 à R12) : prix de chaque nuit, sous-total, remise retenue, net, taxe, total, acompte. */
    private function devis(array $saisie, string $jour): array
    {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $bungalow = (new BungalowModel($this->db))->findById($saisie['id_bungalow']);
        $majorations = new MajorationModel($this->db);

        // R5, R6 : prix de chaque nuit, puis sous-total
        $detail = [];
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = $majorations->getPrixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        // R8, R9 : les deux remises possibles
        $remises = new RemiseModel($this->db);
        $longueDuree = $remises->pourcentageLongueDuree(count($nuits));
        $hauteSaison = $remises->contientHauteSaison($nuits);
        $termines = (new ReservationModel($this->db))->sejoursTermines($saisie['email'], $jour);
        $fidelite = $remises->pourcentageFidelite($termines, $hauteSaison);

        // R10 : on garde la plus forte (longue durée en cas d'égalité)
        $retenue = RemiseModel::meilleureRemise($longueDuree, $fidelite);
        $montantRemise = RemiseModel::montantRemise($sousTotal, $retenue['pourcentage']);
        $net = $sousTotal - $montantRemise;

        // R11 : taxe de séjour, jamais remisée, payée sur place
        $taxe = (new TaxeModel($this->db))->taxeSejour($saisie['adultes'], count($nuits));
        $total = $net + $taxe;

        // R12 : acompte payé en ligne, calculé sur le net (hors taxe)
        $acompte = (new AcompteModel($this->db))->acompte($net, $saisie['arrivee'], $jour);

        $lignes = [
            ['Nombre de nuits', (string) count($nuits)],
            ['Sous-total', $sousTotal],
            ['Séjours terminés du client', (string) $termines],
            ['Remise longue durée possible', $longueDuree > 0 ? "$longueDuree %" : 'aucune'],
            ['Remise de fidélité possible', $hauteSaison ? 'non applicable (haute saison)' : ($fidelite > 0 ? "$fidelite %" : 'aucune')],
            ['Remise retenue', $retenue['pourcentage'] > 0 ? "{$retenue['type']} {$retenue['pourcentage']} %" : 'aucune'],
            ['Montant de la remise', $montantRemise],
            ['Net', $net],
            ['Taxe de séjour (payée sur place)', $taxe],
            ['Total', $total],
            ['Acompte à verser en ligne', $acompte],
        ];

        return ['lignes' => $lignes, 'detail' => $detail];
    }
}