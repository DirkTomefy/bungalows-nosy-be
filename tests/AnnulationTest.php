<?php
declare(strict_types=1);

// Lancer : php tests/AnnulationTest.php
// Chaque essai repart d'une base neuve dans un fichier temporaire (le TP le demande) : data/bungalows.sqlite n'est pas utilisée.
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

/** Base neuve : schéma + données de démonstration. Retourne [connexion, fichier]. */
function baseNeuve(): array
{
    $fichier = sys_get_temp_dir() . '/test-annulation-' . uniqid() . '.sqlite';
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec(file_get_contents(__DIR__ . '/../schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
    return [$db, $fichier];
}

/** Vrai si une AUTRE connexion peut prendre le verrou d'écriture : la transaction a bien été fermée. */
function verrouLibre(string $fichier): bool
{
    $autre = new PDO('sqlite:' . $fichier);
    $autre->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $autre->setAttribute(PDO::ATTR_TIMEOUT, 1);
    try {
        $autre->exec('BEGIN IMMEDIATE');
        $autre->exec('ROLLBACK');
        return true;
    } catch (PDOException) {
        return false;
    }
}

/** [jours avant, pourcentage, pénalité, remboursement, reste dû] d'une annulation acceptée. */
$resume = fn (array $p): array => [$p['jours_avant'], $p['pourcentage'], $p['montant'], $p['remboursement'], $p['reste_du']];

echo "--- Rakoto : Ylang 10 → 14 janvier 2027, net 456 000, versé 137 000 (réservation n° 3) ---\n";
foreach ([
    ['2026-12-27', [14, 0, 0, 137000, 0]],
    ['2027-01-03', [7, 30, 136800, 200, 0]],
    ['2027-01-05', [5, 70, 319200, 0, 182200]],
] as [$jour, $attendu]) {
    [$db, $fichier] = baseNeuve();
    $r = (new ReservationController($db))->annuler(3, $jour);
    verifier("annulation le $jour", $r['ok'] ? $resume($r['penalite']) : $r['erreurs'], $attendu);
    $ligne = $db->query('SELECT statut, penalite, remboursement, annulee_le FROM reservation WHERE id = 3')->fetch();
    verifier('  ligne enregistrée', [$ligne['statut'], (int) $ligne['penalite'], (int) $ligne['remboursement'], $ligne['annulee_le']],
        ['ANNULEE', $attendu[2], $attendu[3], $jour]);
    verifier('  la ligne reste (pas de DELETE)', (int) $db->query('SELECT COUNT(*) FROM reservation WHERE id = 3')->fetchColumn(), 1);
    verifier('  transaction fermée', verrouLibre($fichier), true);
    unlink($fichier);
}

echo "\n--- Vanille 10 → 15 août 2027 (haute saison), client inconnu : net 1 458 000, acompte versé 438 000 ---\n";
foreach ([
    ['2027-07-13', [28, 0, 0, 438000, 0]],
    ['2027-07-28', [13, 70, 1020600, 0, 582600]],
    ['2027-08-06', [4, 70, 1020600, 0, 582600]],
    ['2027-08-07', [3, 100, 1458000, 0, 1020000]],
] as [$jour, $attendu]) {
    [$db, $fichier] = baseNeuve();
    $controleur = new ReservationController($db);
    $r = $controleur->reserver(['id_bungalow' => 2, 'nom_client' => 'Client Inconnu', 'email' => 'inconnu@exemple.mg',
        'arrivee' => '2027-08-10', 'depart' => '2027-08-15', 'adultes' => 2, 'enfants' => 0], '2026-12-18');
    if ($jour === '2027-07-13') {
        verifier('réservation : net, taxe, acompte', [$r['net'], $r['taxe'], $r['acompte']], [1458000, 20000, 438000]);
    }
    $a = $controleur->annuler($r['id'], $jour);
    verifier("annulation le $jour", $a['ok'] ? $resume($a['penalite']) : $a['erreurs'], $attendu);
    unlink($fichier);
}

echo "\n--- Refus ---\n";
[$db, $fichier] = baseNeuve();
$controleur = new ReservationController($db);
$controleur->annuler(3, '2027-01-03');
$avant = json_encode($db->query('SELECT * FROM reservation WHERE id = 3')->fetch());
$termine = "Séjour terminé : la date d'annulation est égale ou postérieure au départ.";
foreach ([
    [3, '2027-01-04', 'Cette réservation est déjà annulée.'],
    [99, '2027-01-04', 'Réservation inconnue.'],
    [4, '2027-01-16', $termine],
    [4, '2027-02-01', $termine],
    [1, '2026-03-05', $termine],
    [5, '2027-02-30', "La date d'annulation n'est pas une date valide (AAAA-MM-JJ)."],
] as [$id, $jour, $motif]) {
    $r = $controleur->annuler($id, $jour);
    verifier("annuler n° $id le $jour", $r['ok'] ? 'annulée' : $r['erreurs'][0], $motif);
}
$r = $controleur->annuler(4, '2027-01-15');
verifier('annuler n° 4 la veille du départ : acceptée à 100 %', $r['ok'] ? $r['penalite']['pourcentage'] : $r['erreurs'], 100);
verifier('une réservation déjà annulée n\'est pas modifiée', json_encode($db->query('SELECT * FROM reservation WHERE id = 3')->fetch()), $avant);
verifier('transaction fermée après les refus', verrouLibre($fichier), true);
unlink($fichier);

echo "\n--- Après annulation ---\n";
$sejour = ['id_bungalow' => 1, 'nom_client' => 'Rakoto Andrianina', 'email' => 'rakoto@exemple.mg',
    'arrivee' => '2027-01-10', 'depart' => '2027-01-14', 'adultes' => 2, 'enfants' => 0];
[$db, $fichier] = baseNeuve();
$controleur = new ReservationController($db);
verifier('avant annulation, le séjour est occupé', $controleur->reserver($sejour, '2026-12-18')['ok'], false);
$controleur->annuler(3, '2027-01-03');
verifier('après annulation, la même réservation est acceptée', $controleur->reserver($sejour, '2026-12-18')['ok'], true);
unlink($fichier);

[$db, $fichier] = baseNeuve();
$controleur = new ReservationController($db);
$reservations = new ReservationModel($db);
$avant = $reservations->sejoursTermines('rakoto@exemple.mg', '2027-02-01');
$controleur->annuler(3, '2027-01-03');
verifier('un séjour annulé ne compte pas pour la fidélité (R9)', $reservations->sejoursTermines('rakoto@exemple.mg', '2027-02-01'), $avant - 1);
unlink($fichier);

printf("\n%d / %d tests réussis\n", $ok, $total);
exit($ok === $total ? 0 : 1);
