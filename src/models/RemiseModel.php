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

    public function pourcentageFidelite(int $sejoursTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }

        $st = $this->db->prepare(
            'SELECT pourcentage FROM remise_fidelite
              WHERE min_sejours <= :sejours
              ORDER BY min_sejours DESC
              LIMIT 1'
        );
        $st->bindValue(':sejours', $sejoursTermines, PDO::PARAM_INT);
        $st->execute();
        $pourcentage = $st->fetchColumn();
        return $pourcentage === false ? 0 : (int) $pourcentage;
    }

    public function contientHauteSaison(array $nuits): bool
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM saison WHERE nom = 'HAUTE' AND :md BETWEEN debut AND fin"
        );
        foreach ($nuits as $nuit) {
            $st->execute([':md' => substr($nuit, 5)]);
            if ((int) $st->fetchColumn() > 0) {
                return true;
            }
        }
        return false;
    }

    
    public static function meilleureRemise(int $longueDuree, int $fidelite): array
    {
        if ($longueDuree === 0 && $fidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }
        if ($fidelite > $longueDuree) {   
            return ['type' => 'fidélité', 'pourcentage' => $fidelite];
        }
        return ['type' => 'longue durée', 'pourcentage' => $longueDuree];
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}