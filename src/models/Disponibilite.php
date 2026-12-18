<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db) {}

   
    public function conflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int
    {
        $sql = "SELECT
                  (SELECT COUNT(*) FROM reservation
                    WHERE id_bungalow = :b1 AND statut = 'CONFIRMEE'
                      AND arrivee < :depart1 AND :arrivee1 < depart
                      AND (:ignorer1 IS NULL OR id <> :ignorer2))
                + (SELECT COUNT(*) FROM fermeture
                    WHERE id_bungalow = :b2
                      AND debut < :depart2 AND :arrivee2 < fin)";
        $st = $this->db->prepare($sql);
        $st->bindValue(':b1', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':b2', $idBungalow, PDO::PARAM_INT);
        $st->bindValue(':arrivee1', $arrivee);
        $st->bindValue(':arrivee2', $arrivee);
        $st->bindValue(':depart1', $depart);
        $st->bindValue(':depart2', $depart);
        $type = $ignorer === null ? PDO::PARAM_NULL : PDO::PARAM_INT;
        $st->bindValue(':ignorer1', $ignorer, $type);
        $st->bindValue(':ignorer2', $ignorer, $type);
        $st->execute();
        return (int) $st->fetchColumn();
    }

    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        return $this->conflits($idBungalow, $arrivee, $depart, $ignorer) === 0;
    }
}
