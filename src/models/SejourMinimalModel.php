<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

class SejourMinimalModel extends Model
{
    /** Nombre minimal de nuits exigé pour une nuit 'AAAA-MM-JJ' (1 si aucune règle). */
    public function nuitsMinimumNuit(string $nuit): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(MAX(nuits_min), 1)
             FROM sejour_minimal
             WHERE :mj BETWEEN debut AND fin'
        );
        $stmt->execute([':mj' => substr($nuit, 5)]);

        return (int) $stmt->fetchColumn();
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