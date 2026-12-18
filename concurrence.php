<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (niveau 3, R15). Lancer depuis la racine du projet :  php concurrence.php
 *
 * Deux connexions SQLite ouvertes sur le MÊME fichier jouent deux clients qui veulent
 * Ylang du 20 au 22 février 2027 au même moment.
 *   (a) sans verrou : vérifier puis insérer laisse passer une double réservation ;
 *   (b) avec la méthode protégée (BEGIN IMMEDIATE) : la seconde demande est refusée
 *       tant que la première est en cours, puis refusée car le bungalow est occupé.
 *
 * Le script travaille sur un fichier temporaire : data/bungalows.sqlite n'est pas touché.
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Controllers\ReservationController;
use Bungalows\models\Disponibilite;
use Bungalows\models\ReservationModel;

const BUNGALOW = 1;            // Ylang
const ARRIVEE = '2027-02-20';
const DEPART = '2027-02-22';
const JOUR = '2026-12-18';

/** Nouvelle base (schéma + données de démonstration) dans un fichier temporaire. */
function nouvelleBase(): string
{
    $fichier = sys_get_temp_dir() . '/concurrence-' . uniqid() . '.sqlite';
    $db = connexion($fichier, 5);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $fichier;
}

/** Une connexion = un client. $attente : secondes d'attente maximale si la base est verrouillée. */
function connexion(string $fichier, int $attente): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, $attente);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function demande(string $nom, string $email): array
{
    return [
        'id_bungalow' => BUNGALOW, 'nom_client' => $nom, 'email' => $email,
        'arrivee' => ARRIVEE, 'depart' => DEPART, 'adultes' => 2, 'enfants' => 0,
    ];
}

function reservationsSurLeSejour(PDO $db): int
{
    $st = $db->prepare("SELECT COUNT(*) FROM reservation
                         WHERE id_bungalow = ? AND statut = 'CONFIRMEE' AND arrivee < ? AND ? < depart");
    $st->execute([BUNGALOW, DEPART, ARRIVEE]);
    return (int) $st->fetchColumn();
}

echo "Séjour disputé : Ylang du " . ARRIVEE . " au " . DEPART . "\n";

// ---------------------------------------------------------------------------------------------
echo "\n=== (a) Sans verrou : vérifier, puis insérer ===\n";
$fichier = nouvelleBase();
$client1 = connexion($fichier, 5);
$client2 = connexion($fichier, 5);

$libre1 = (new Disponibilite($client1))->estLibre(BUNGALOW, ARRIVEE, DEPART);
echo "1. Client 1 vérifie : " . ($libre1 ? 'libre' : 'occupé') . "\n";
$libre2 = (new Disponibilite($client2))->estLibre(BUNGALOW, ARRIVEE, DEPART);
echo "2. Client 2 vérifie : " . ($libre2 ? 'libre' : 'occupé') . "   (le client 1 n'a pas encore inséré)\n";

$donnees = ['net' => 240000, 'taxe' => 8000, 'verse' => 72000, 'cree_le' => JOUR];
if ($libre1) {
    (new ReservationModel($client1))->insert(demande('Rakoto Andrianina', 'rakoto@exemple.mg') + $donnees);
    echo "3. Client 1 insère sa réservation.\n";
}
if ($libre2) {
    (new ReservationModel($client2))->insert(demande('Rasoa Miora', 'rasoa@exemple.mg') + $donnees);
    echo "4. Client 2 insère sa réservation.\n";
}
$n = reservationsSurLeSejour($client1);
echo "=> Réservations CONFIRMEE sur ce séjour : $n" . ($n > 1 ? '  ← DOUBLE RÉSERVATION' : '') . "\n";
$client1 = $client2 = null;
unlink($fichier);

// ---------------------------------------------------------------------------------------------
echo "\n=== (b) Avec la réservation protégée (BEGIN IMMEDIATE) ===\n";
$fichier = nouvelleBase();
$client1 = connexion($fichier, 5);
$client2 = connexion($fichier, 1);   // attend au plus 1 s le verrou, pour que la démonstration ne bloque pas

// Le client 1 est au milieu de sa réservation : il a pris le verrou et vérifié, mais n'a pas encore inséré.
// (Ce sont les premières étapes de ReservationController::reserver, arrêtées à mi-chemin.)
$client1->exec('BEGIN IMMEDIATE');
$libre1 = (new Disponibilite($client1))->estLibre(BUNGALOW, ARRIVEE, DEPART);
echo "1. Client 1 : BEGIN IMMEDIATE, vérifie : " . ($libre1 ? 'libre' : 'occupé') . " (transaction encore ouverte)\n";

// Le client 2 appelle la vraie méthode protégée pendant ce temps.
$r = (new ReservationController($client2))->reserver(demande('Rasoa Miora', 'rasoa@exemple.mg'), JOUR);
echo "2. Client 2 : reserver() → " . ($r['ok'] ? "ACCEPTÉE (n° {$r['id']})" : 'refusée : ' . implode(' / ', $r['erreurs'])) . "\n";

(new ReservationModel($client1))->insert(demande('Rakoto Andrianina', 'rakoto@exemple.mg') + $donnees);
$client1->exec('COMMIT');
echo "3. Client 1 insère et fait COMMIT : le verrou est libéré.\n";

$r = (new ReservationController($client2))->reserver(demande('Rasoa Miora', 'rasoa@exemple.mg'), JOUR);
echo "4. Client 2 réessaie reserver() → " . ($r['ok'] ? "ACCEPTÉE (n° {$r['id']})" : 'refusée : ' . implode(' / ', $r['erreurs'])) . "\n";

$n = reservationsSurLeSejour($client1);
echo "=> Réservations CONFIRMEE sur ce séjour : $n" . ($n > 1 ? '  ← DOUBLE RÉSERVATION' : '  (aucune double réservation)') . "\n";

// Deux appels complets à la méthode protégée, l'un après l'autre : le second est refusé.
echo "\n=== (b bis) Deux appels complets à reserver() sur Vanille, 10 → 13 février 2027 ===\n";
$vanille = ['id_bungalow' => 2, 'arrivee' => '2027-02-10', 'depart' => '2027-02-13'];
foreach ([[$client1, 'Client 1'], [$client2, 'Client 2']] as [$db, $nom]) {
    $r = (new ReservationController($db))->reserver($vanille + demande($nom, strtolower(str_replace(' ', '', $nom)) . '@exemple.mg'), JOUR);
    echo "$nom : " . ($r['ok'] ? "acceptée (n° {$r['id']}, acompte {$r['acompte']} Ar)" : 'refusée : ' . implode(' / ', $r['erreurs'])) . "\n";
}

$client1 = $client2 = null;
unlink($fichier);