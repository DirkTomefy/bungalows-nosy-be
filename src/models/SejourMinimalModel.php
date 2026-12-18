<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

class SejourMinimalModel extends Model
{
    private const NUITS_HAUTE_SAISON = 3;

    /**
     * Nombre minimal de nuits exigé pour une nuit 'AAAA-MM-JJ' (1 si aucune règle) :
     * la plus forte des fêtes (table sejour_minimal) et de la haute saison (table saison).
     */
    public function nuitsMinimumNuit(string $nuit): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(MAX(nuits_min), 1)
             FROM sejour_minimal
             WHERE :mj BETWEEN debut AND fin'
        );
        $stmt->execute([':mj' => substr($nuit, 5)]);
        $fetes = (int) $stmt->fetchColumn();

        return (new MajorationModel($this->db))->estHauteSaison($nuit)
            ? max($fetes, self::NUITS_HAUTE_SAISON)
            : $fetes;
    }

    /** Séjour minimal exigé pour un séjour : le maximum sur toutes ses nuits (arrivée incluse, départ exclu). */
    public function nuitsMinimum(string $arrivee, string $depart): int
    {
        $max = 1;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $max = max($max, $this->nuitsMinimumNuit($nuit));
        }
        return $max;
    }
}