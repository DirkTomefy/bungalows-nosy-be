<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

final class RemiseModel extends Model
{
   
    public function pourcentageLongueDuree(int $nbNuits): int
    {
        $st = $this->db->prepare(
            'SELECT pourcentage FROM remise_duree
              WHERE min_nuits <= :nuits
              ORDER BY min_nuits DESC
              LIMIT 1'
        );
        $st->bindValue(':nuits', $nbNuits, PDO::PARAM_INT);
        $st->execute();
        $pourcentage = $st->fetchColumn();
        return $pourcentage === false ? 0 : (int) $pourcentage;
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}