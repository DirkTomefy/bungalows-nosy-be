<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Base;
use PDO;

class BungalowModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Base::ouvrir();
    }

    public function findAll(): array
    {
        return $this->db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $bungalow = $stmt->fetch();
        return $bungalow === false ? null : $bungalow;
    }

    public function insert(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO bungalow (nom, capacite, prix_base) VALUES (:nom, :capacite, :prix_base)'
        );
        $stmt->execute([
            ':nom'       => (string) $data['nom'],
            ':capacite'  => (int) $data['capacite'],
            ':prix_base' => (int) $data['prix_base'],
        ]);

        return (int) $this->db->lastInsertId();
    }
}