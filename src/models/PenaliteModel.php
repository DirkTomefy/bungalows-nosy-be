<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;
use InvalidArgumentException;

class PenaliteModel extends Model
{
    /** Calcule la pénalité d'annulation (R13) sans l'enregistrer. */
    public function makePenalite(int $idReservation, string $dateAnnulation): array
    {
        $stmt = $this->db->prepare('SELECT arrivee, net, verse FROM reservation WHERE id = :id');
        $stmt->execute([':id' => $idReservation]);
        $reservation = $stmt->fetch();

        if ($reservation === false) {
            throw new InvalidArgumentException("Réservation $idReservation introuvable.");
        }

        $arrivee = (string) $reservation['arrivee'];
        $net     = (int) $reservation['net'];
        $verse   = (int) $reservation['verse'];

        $joursAvant  = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = $this->estHauteSaison($arrivee);
        if ($hauteSaison) {
            $pourcentage = $this->pourcentage($hauteSaison, $joursAvant)* 2;
        }
        else{
            $pourcentage = $this->pourcentage($hauteSaison, $joursAvant);
        }
        

        // Arrondi à l'ariary le plus proche, 0,5 vers le haut
        $montant = intdiv($net * $pourcentage + 50, 100);

        return [
            'id_reservation'  => $idReservation,
            'date_annulation' => $dateAnnulation,
            'jours_avant'     => $joursAvant,
            'haute_saison'    => $hauteSaison,
            'pourcentage'     => $pourcentage,
            'net'             => $net,
            'montant'         => $montant,
            'verse'           => $verse,
            'remboursement'   => max(0, $verse - $montant),
            'reste_du'        => max(0, $montant - $verse),
        ];
    }

        /** R14 : seule la nuit d'arrivée compte pour savoir si on est en haute saison. */
    private function estHauteSaison(string $arrivee): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM saison
             WHERE nom = 'HAUTE' AND :mj BETWEEN debut AND fin"
        );
        $stmt->execute([':mj' => substr($arrivee, 5)]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function pourcentage(bool $hauteSaison, int $joursAvant): int
    {
        $stmt = $this->db->prepare(
            'SELECT pourcentage FROM bareme_penalite
             WHERE haute_saison = :haute
               AND (jours_min IS NULL OR :jours >= jours_min)
               AND (jours_max IS NULL OR :jours <= jours_max)
             LIMIT 1'
        );
        $stmt->execute([':haute' => $hauteSaison ? 1 : 0, ':jours' => $joursAvant]);
        $pourcentage = $stmt->fetchColumn();

        return $pourcentage === false ? 100 : (int) $pourcentage;
    }
}