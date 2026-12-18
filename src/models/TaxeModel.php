<?php
declare(strict_types=1);

namespace Bungalows\models;

use RuntimeException;

final class TaxeModel extends Model
{
 
    public function taxeSejour(int $adultes, int $nbNuits): int
    {
        $bareme = $this->db->query('SELECT montant_par_adulte, max_nuits FROM taxe_sejour WHERE id = 1')->fetch();
        if ($bareme === false) {
            throw new RuntimeException('Barème de la taxe de séjour absent (table taxe_sejour vide).');
        }

        $nuitsComptees = min($nbNuits, (int) $bareme['max_nuits']);
        return (int) $bareme['montant_par_adulte'] * $adultes * $nuitsComptees;
    }
}