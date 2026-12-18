<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Base;
use PDO;

/** Base commune des modèles : la connexion est reçue, ou ouverte par défaut. */
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Base::ouvrir();
    }
}
