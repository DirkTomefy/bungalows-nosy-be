<?php
namespace Bungalows\models;

use PDO;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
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
}