<?php
declare(strict_types=1);

// Lancer : php tests/ReservationTest.php
// Base dans un fichier temporaire (il faut deux connexions sur le même fichier) : data/bungalows.sqlite n'est pas utilisée.
require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Controllers\ReservationController;
use Bungalows\models\ReservationModel;

$ok = 0;
$total = 0;

function verifier(string $nom, mixed $obtenu, mixed $attendu): void
{
    global $ok, $total;
    $total++;
    $texte = json_encode($obtenu, JSON_UNESCAPED_UNICODE);
    if ($obtenu === $attendu) {
        $ok++;
        echo "OK     $nom = $texte\n";
    } else {
        echo "ECHEC  $nom = $texte (attendu " . json_encode($attendu, JSON_UNESCAPED_UNICODE) . ")\n";
    }
}

function connexion(string $fichier, int $attente = 5): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, $attente);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

/** Vrai si une AUTRE connexion peut prendre le verrou d'écriture : la transaction précédente a bien été fermée. */
function verrouLibre(string $fichier): bool
{
    $autre = connexion($fichier, 1);
    try {
        $autre->exec('BEGIN IMMEDIATE');
        $autre->exec('ROLLBACK');
        return true;
    } catch (PDOException) {
        return false;
    }
}

$fichier = sys_get_temp_dir() . '/test-reservation-' . uniqid() . '.sqlite';
$db = connexion($fichier);
$db->exec(file_get_contents(__DIR__ . '/../schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$controleur = new ReservationController($db);
$reservations = new ReservationModel($db);
$jour = '2026-12-18';

$aout = [
    'id_bungalow' => 2, 'nom_client' => 'Client Inconnu', 'email' => 'inconnu@exemple.mg',
    'arrivee' => '2027-08-10', 'depart' => '2027-08-15', 'adultes' => 2, 'enfants' => 0,
];

echo "--- Réservation acceptée (énoncé : Vanille 10 → 15 août 2027) ---\n";
$r = $controleur->reserver($aout, $jour);
verifier('acceptée', $r['ok'], true);
$ligne = $db->query("SELECT * FROM reservation WHERE id = {$r['id']}")->fetch();
verifier('net enregistré', (int) $ligne['net'], 1458000);
verifier('taxe enregistrée', (int) $ligne['taxe'], 20000);
verifier('acompte enregistré comme versé', (int) $ligne['verse'], 438000);
verifier('statut', $ligne['statut'], 'CONFIRMEE');
verifier('créée à la date du jour simulée', $ligne['cree_le'], $jour);
verifier('transaction fermée après COMMIT', verrouLibre($fichier), true);

echo "\n--- Deux fois de suite le même séjour ---\n";
$r2 = $controleur->reserver($aout, $jour);
verifier('seconde refusée', $r2['ok'], false);
verifier('motif', $r2['erreurs'], ['Bungalow occupé ou fermé sur au moins une nuit de ce séjour.']);
verifier('transaction fermée après refus (ROLLBACK)', verrouLibre($fichier), true);

echo "\n--- Après annulation, la même réservation est acceptée ---\n";
$db->exec("UPDATE reservation SET statut = 'ANNULEE', annulee_le = '2027-07-13' WHERE id = {$r['id']}");
$r3 = $controleur->reserver($aout, $jour);
verifier('acceptée à nouveau', $r3['ok'], true);
verifier('nouvelle ligne', $r3['id'] !== $r['id'], true);

echo "\n--- Refus avant enregistrement ---\n";
$avant = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
$r4 = $controleur->reserver(['id_bungalow' => 1, 'adultes' => 2, 'enfants' => 1,
    'arrivee' => '2027-02-10', 'depart' => '2027-02-13'] + $aout, $jour);
verifier('capacité dépassée : refusée', $r4['ok'], false);
$r5 = $controleur->reserver(['nom_client' => ''] + $aout, $jour);
verifier('nom vide : refusée', $r5['erreurs'], ['Le nom du client est obligatoire pour réserver.']);
$r6 = $controleur->reserver(['email' => ''] + $aout, $jour);
verifier('courriel vide : refusée', $r6['erreurs'], ['Le courriel du client est obligatoire pour réserver.']);
verifier('aucune ligne ajoutée', (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn(), $avant);
verifier('transaction fermée', verrouLibre($fichier), true);

echo "\n--- Exception au milieu : ROLLBACK quand même ---\n";
$db->exec('DELETE FROM taxe_sejour');   // le calcul de la taxe va lever une exception
$exception = false;
try {
    $controleur->reserver(['arrivee' => '2027-10-04', 'depart' => '2027-10-07'] + $aout, $jour);
} catch (RuntimeException) {
    $exception = true;
}
verifier('exception remontée', $exception, true);
verifier('rien enregistré', (int) $db->query("SELECT COUNT(*) FROM reservation WHERE arrivee = '2027-10-04'")->fetchColumn(), 0);
verifier('transaction fermée malgré l\'exception', verrouLibre($fichier), true);
$db->exec('INSERT INTO taxe_sejour (id, montant_par_adulte, max_nuits) VALUES (1, 2000, 7)');

echo "\n--- Concurrence : une autre connexion tient le verrou ---\n";
$autre = connexion($fichier);
$autre->exec('BEGIN IMMEDIATE');
$pressee = new ReservationController(connexion($fichier, 1));
$r7 = $pressee->reserver(['arrivee' => '2027-10-04', 'depart' => '2027-10-07'] + $aout, $jour);
verifier('refusée tant que l\'autre est en cours', $r7['erreurs'], ['Une autre réservation est en cours, veuillez réessayer.']);
$autre->exec('ROLLBACK');
$r8 = $pressee->reserver(['arrivee' => '2027-10-04', 'depart' => '2027-10-07'] + $aout, $jour);
verifier('acceptée une fois le verrou libéré', $r8['ok'], true);

echo "\n--- R9 : un séjour futur ou annulé ne compte pas comme terminé ---\n";
$nouveau = ['email' => 'nouveau@exemple.mg', 'arrivee' => '2027-02-10', 'depart' => '2027-02-13'] + $aout;
$r9 = $controleur->reserver($nouveau, $jour);
verifier('séjour réservé', $r9['ok'], true);
verifier('futur : 0 terminé', $reservations->sejoursTermines('nouveau@exemple.mg', $jour), 0);
verifier('veille du départ : 0 terminé', $reservations->sejoursTermines('nouveau@exemple.mg', '2027-02-12'), 0);
verifier('jour du départ : 1 terminé', $reservations->sejoursTermines('nouveau@exemple.mg', '2027-02-13'), 1);
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = {$r9['id']}");
verifier('annulé : 0 terminé', $reservations->sejoursTermines('nouveau@exemple.mg', '2027-02-13'), 0);

$db = $autre = $pressee = $controleur = $reservations = null;
unlink($fichier);

printf("\n%d / %d tests réussis\n", $ok, $total);
exit($ok === $total ? 0 : 1);