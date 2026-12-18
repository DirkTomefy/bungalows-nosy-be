<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

class MajorationModel extends Model
{
    private const JOURS = [
        1 => 'LUNDI', 2 => 'MARDI', 3 => 'MERCREDI', 4 => 'JEUDI',
        5 => 'VENDREDI', 6 => 'SAMEDI', 7 => 'DIMANCHE',
    ];

    /** Pourcentage de la saison pour une date 'AAAA-MM-JJ' (100 si aucune saison ne correspond). */
    public function pourcentageSaison(string $date): int
    {
        $stmt = $this->db->prepare(
            'SELECT pourcentage FROM saison WHERE :mj BETWEEN debut AND fin LIMIT 1'
        );
        $stmt->execute([':mj' => substr($date, 5)]);
        $pourcentage = $stmt->fetchColumn();

        return $pourcentage === false ? 100 : (int) $pourcentage;
    }

    /** Vrai si la nuit 'AAAA-MM-JJ' est dans une saison HAUTE : seule définition de la haute saison. */
    public function estHauteSaison(string $nuit): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM saison WHERE nom = 'HAUTE' AND :mj BETWEEN debut AND fin"
        );
        $stmt->execute([':mj' => substr($nuit, 5)]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /** Pourcentage du jour de la semaine pour une date 'AAAA-MM-JJ' (100 si pas de majoration). */
    public function pourcentageJour(string $date): int
    {
        $jour = self::JOURS[(int) Dates::lire($date)->format('N')];

        $stmt = $this->db->prepare(
            'SELECT pourcentage FROM majoration_jour WHERE jour = :jour LIMIT 1'
        );
        $stmt->execute([':jour' => $jour]);
        $pourcentage = $stmt->fetchColumn();

        return $pourcentage === false ? 100 : (int) $pourcentage;
    }

    /** Prix d'une nuit en entiers : base × saison % × jour % / 10 000, arrondi à 0,5 vers le haut (R5, R6). */
    public function getPrixNuit(int $base, string $date): int
    {
        return intdiv($base * $this->pourcentageSaison($date) * $this->pourcentageJour($date) + 5000, 10000);
    }

}