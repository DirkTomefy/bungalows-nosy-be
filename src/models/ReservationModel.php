<?php
namespace Bungalows\models;

use Bungalows\Base;
use Bungalows\Dates;
use PDO;

class ReservationModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Base::ouvrir();
    }

    /**
     * Insère une nouvelle réservation et retourne son id.
     *
     * Champs attendus dans $data :
     *   id_bungalow, nom_client, email, arrivee, depart,
     *   adultes, enfants (optionnel, 0 par défaut),
     *   net, taxe, verse
     *
     * statut = 'CONFIRMEE' et cree_le = maintenant par défaut.
     * penalite, remboursement et annulee_le restent NULL (renseignés à l'annulation).
     */

    public static function validerDates(array $r): array
    {
        $erreurs = [];

        if (Dates::lire($r['arrivee']) === null) {
            $erreurs['arrivee'] = "La date d'arrivée doit être une date valide au format AAAA-MM-JJ.";
        }
        if (Dates::lire($r['depart']) === null) {
            $erreurs['depart'] = "La date de départ doit être une date valide au format AAAA-MM-JJ.";
        }

        if (!empty($erreurs)) {
            return $erreurs;
        }

        if (Dates::ecartJours(date('Y-m-d'), $r['arrivee']) < 0) {
            $erreurs['arrivee'] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if (Dates::ecartJours($r['arrivee'], $r['depart']) <= 0) {
            $erreurs['depart'] = "La date de départ doit être strictement après la date d'arrivée.";
        }

        return $erreurs;
    }
    public function insert(array $data): int
    {
        $sql = "INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart,
                    :adultes, :enfants, :statut, :net, :taxe, :verse, :cree_le
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => (int) $data['id_bungalow'],
            ':nom_client'  => $data['nom_client'],
            ':email'       => $data['email'],
            ':arrivee'     => $data['arrivee'],
            ':depart'      => $data['depart'],
            ':adultes'     => (int) $data['adultes'],
            ':enfants'     => (int) ($data['enfants'] ?? 0),
            ':statut'      => $data['statut'] ?? 'CONFIRMEE',
            ':net'         => (int) $data['net'],
            ':taxe'        => (int) $data['taxe'],
            ':verse'       => (int) $data['verse'],
            ':cree_le'     => $data['cree_le'] ?? date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->lastInsertId();
    }
     public function validerBungalow(array $r): array
    {
        $erreurs = [];

        $bungalow = (new BungalowModel($this->db))->findById($r['id_bungalow']);

        if ($bungalow === null) {
            $erreurs['id_bungalow'] = "Ce bungalow n'existe pas.";
            return $erreurs;
        }

        if ($r['adultes'] + $r['enfants'] > (int) $bungalow['capacite']) {
            $erreurs['capacite'] = "Ce bungalow accueille au maximum {$bungalow['capacite']} personnes.";
        }

        return $erreurs;
    }
    public function validerSejour(array $r): array
    {
        $erreurs = [];

        if (Dates::ecartJours($r['arrivee'], $r['depart']) > 30) {
            $erreurs['depart'] = "Un séjour dure 30 nuits au plus.";
        }
        if ($r['adultes'] < 1) {
            $erreurs['adultes'] = "Il faut au moins un adulte.";
        }

        return $erreurs;
    }
    public function valider(array $r): array
    {
        $erreurs = $this->validerDates($r);

        if (empty($erreurs)) {
            $erreurs = $this->validerSejour($r);
        }

        return $erreurs + $this->validerBungalow($r);
    }
}