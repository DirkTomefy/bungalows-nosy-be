<?php
namespace Bungalows\models;

use Bungalows\Dates;

class ReservationModel extends Model
{
    /** R1. $jour est la date du jour, reçue en paramètre (simulation possible). */
    public static function validerDates(array $r, string $jour): array
    {
        $erreurs = [];

        if (Dates::lire($jour) === null) {
            $erreurs['jour'] = "La date du jour doit être une date valide au format AAAA-MM-JJ.";
        }
        if (Dates::lire($r['arrivee']) === null) {
            $erreurs['arrivee'] = "La date d'arrivée doit être une date valide au format AAAA-MM-JJ.";
        }
        if (Dates::lire($r['depart']) === null) {
            $erreurs['depart'] = "La date de départ doit être une date valide au format AAAA-MM-JJ.";
        }

        if (!empty($erreurs)) {
            return $erreurs;
        }

        if (Dates::ecartJours($jour, $r['arrivee']) < 0) {
            $erreurs['arrivee'] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if (Dates::ecartJours($r['arrivee'], $r['depart']) <= 0) {
            $erreurs['depart'] = "La date de départ doit être strictement après la date d'arrivée.";
        }

        return $erreurs;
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

    public function trouver(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /** Annulation logique (R13) : la ligne reste, son statut devient ANNULEE. */
    public function marquerAnnulee(int $id, int $penalite, int $remboursement, string $jour): void
    {
        $stmt = $this->db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $stmt->execute([':penalite' => $penalite, ':remboursement' => $remboursement, ':jour' => $jour, ':id' => $id]);
    }

    /** R9 : séjours CONFIRMEE du client dont le départ est à la date du jour ou avant (courriel sans casse ni espaces). */
    public function sejoursTermines(string $email, string $jour): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservation
              WHERE lower(trim(email)) = :email AND statut = 'CONFIRMEE' AND depart <= :jour"
        );
        $stmt->execute([':email' => strtolower(trim($email)), ':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    public function validerBungalow(array $r): array
    {
        $erreurs = [];

        $bungalow = (new BungalowModel($this->db))->findById($r['id_bungalow']);

        if ($bungalow === null) {
            $erreurs['id_bungalow'] = "Ce bungalow n'existe pas.";
            return $erreurs;
        }

        // R3 : deux enfants occupent une place, arrondi à l'entier supérieur.
        $places = $r['adultes'] + intdiv($r['enfants'] + 1, 2);
        if ($places > (int) $bungalow['capacite']) {
            $erreurs['capacite'] = "Capacité dépassée : $places places nécessaires pour {$bungalow['capacite']}.";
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
        if ($r['enfants'] < 0) {
            $erreurs['enfants'] = "Le nombre d'enfants ne peut pas être négatif.";
        }

        return $erreurs;
    }

    /** Un refus de date s'affiche seul ; les refus de durée, d'adulte et de capacité se cumulent. */
    public function valider(array $r, string $jour): array
    {
        $erreurs = self::validerDates($r, $jour);
        if (!empty($erreurs)) {
            return $erreurs;
        }

        return $this->validerSejour($r) + $this->validerBungalow($r);
    }
}
