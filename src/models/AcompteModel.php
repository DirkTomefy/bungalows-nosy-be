<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;
use RuntimeException;

final class AcompteModel extends Model
{
   
    public function acompte(int $net, string $arrivee, string $jour): int
    {
        $bareme = $this->db->query('SELECT pourcentage, arrondi, delai_jours FROM acompte WHERE id = 1')->fetch();
        if ($bareme === false) {
            throw new RuntimeException("Barème de l'acompte absent (table acompte vide).");
        }

        // Arrivée proche : le net entier est exigé.
        if (Dates::ecartJours($jour, $arrivee) < (int) $bareme['delai_jours']) {
            return $net;
        }

        // net × pourcentage / 100, arrondi au multiple supérieur de `arrondi`, en entiers seulement :
        // division entière « vers le haut » = intdiv(a + b - 1, b).
        $diviseur = 100 * (int) $bareme['arrondi'];
        $acompte = intdiv($net * (int) $bareme['pourcentage'] + $diviseur - 1, $diviseur) * (int) $bareme['arrondi'];

        return min($acompte, $net);
    }
}