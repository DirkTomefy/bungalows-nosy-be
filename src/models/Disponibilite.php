<?php
declare(strict_types=1);

namespace Bungalows\models;

/** Disponibilité d'un bungalow (R2), calculée par une seule requête SQL. */
final class Disponibilite extends Model
{
    /** Réservations CONFIRMEE (sauf $ignorer) et fermetures ayant au moins une nuit en commun avec le séjour. */
    public function conflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int
    {
        // « id IS NOT NULL » est toujours vrai : sans $ignorer, aucune réservation n'est écartée.
        $st = $this->db->prepare(
            "SELECT
               (SELECT COUNT(*) FROM reservation
                 WHERE id_bungalow = :bungalow AND statut = 'CONFIRMEE'
                   AND arrivee < :depart AND :arrivee < depart
                   AND id IS NOT :ignorer)
             + (SELECT COUNT(*) FROM fermeture
                 WHERE id_bungalow = :bungalow
                   AND debut < :depart AND :arrivee < fin)"
        );
        $st->execute([
            ':bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':ignorer' => $ignorer,
        ]);
        return (int) $st->fetchColumn();
    }

    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        return $this->conflits($idBungalow, $arrivee, $depart, $ignorer) === 0;
    }
}
