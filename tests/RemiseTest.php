<?php
declare(strict_types=1);

// Lancer : php tests/RemiseTest.php   (base en mémoire, avec seed.sql : data/bungalows.sqlite n'est pas utilisée)
require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\RemiseModel;
use Bungalows\models\ReservationModel;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$remises = new RemiseModel($db);
$reservations = new ReservationModel($db);
$ok = 0;
$total = 0;

function verifier(string $nom, mixed $obtenu, mixed $attendu): void
{
    global $ok, $total;
    $total++;
    $texte = json_encode($obtenu);
    if ($obtenu === $attendu) {
        $ok++;
        echo "OK     $nom = $texte\n";
    } else {
        echo "ECHEC  $nom = $texte (attendu " . json_encode($attendu) . ")\n";
    }
}

$jour = '2026-12-18';

echo "--- R8 : pourcentageLongueDuree ---\n";
foreach ([[1, 0], [6, 0], [7, 10], [13, 10], [14, 15], [30, 15]] as [$nuits, $attendu]) {
    verifier("$nuits nuits", $remises->pourcentageLongueDuree($nuits), $attendu);
}

echo "\n--- R8 : montantRemise (arrondi 0,5 vers le haut) ---\n";
verifier('exemple B : 1 332 000 à 10 %', RemiseModel::montantRemise(1332000, 10), 133200);
verifier('exemple F : 3 700 000 à 15 %', RemiseModel::montantRemise(3700000, 15), 555000);
verifier('5 à 10 % (0,5)', RemiseModel::montantRemise(5, 10), 1);
verifier('4 à 10 % (0,4)', RemiseModel::montantRemise(4, 10), 0);

echo "\n--- R9 : pourcentageFidelite ---\n";
foreach ([[0, 0], [1, 0], [2, 5], [4, 5], [5, 8], [9, 8]] as [$sejours, $attendu]) {
    verifier("$sejours séjours terminés", $remises->pourcentageFidelite($sejours, false), $attendu);
}
verifier('5 séjours en haute saison : non applicable', $remises->pourcentageFidelite(5, true), 0);

echo "\n--- R9 : contientHauteSaison (une seule nuit suffit) ---\n";
$haute = fn (string $arrivee, string $depart): bool => $remises->contientHauteSaison(Dates::nuits($arrivee, $depart));
verifier('8 → 15 février', $haute('2027-02-08', '2027-02-15'), false);
verifier('13 → 18 juillet (nuits du 15, 16, 17)', $haute('2027-07-13', '2027-07-18'), true);
verifier('14 → 15 juillet (nuit du 14, moyenne)', $haute('2027-07-14', '2027-07-15'), false);
verifier('14 → 16 juillet (nuit du 15)', $haute('2027-07-14', '2027-07-16'), true);
verifier('15 → 16 septembre (dernière nuit haute)', $haute('2027-09-15', '2027-09-16'), true);
verifier('16 → 17 septembre', $haute('2027-09-16', '2027-09-17'), false);
verifier('14 → 15 décembre (nuit du 14, basse)', $haute('2027-12-14', '2027-12-15'), false);
verifier('15 → 16 décembre (première nuit haute)', $haute('2027-12-15', '2027-12-16'), true);
verifier('5 → 7 janvier (nuit du 5)', $haute('2027-01-05', '2027-01-07'), true);
verifier('6 → 8 janvier (nuit du 6, basse)', $haute('2027-01-06', '2027-01-08'), false);

echo "\n--- R9 : sejoursTermines (date du jour $jour) ---\n";
verifier('Rakoto : 2 terminés, le séjour de janvier 2027 est futur', $reservations->sejoursTermines('rakoto@exemple.mg', $jour), 2);
verifier('Faly : 5 terminés, celui de février 2027 est futur', $reservations->sejoursTermines('faly@exemple.mg', $jour), 5);
verifier('Rasoa : aucun', $reservations->sejoursTermines('rasoa@exemple.mg', $jour), 0);
verifier('client inconnu', $reservations->sejoursTermines('inconnu@exemple.mg', $jour), 0);
verifier('courriel avec espaces et majuscules', $reservations->sejoursTermines('  FALY@Exemple.MG ', $jour), 5);
verifier('veille du départ de Rakoto (14 janvier)', $reservations->sejoursTermines('rakoto@exemple.mg', '2027-01-13'), 2);
verifier('jour du départ de Rakoto', $reservations->sejoursTermines('rakoto@exemple.mg', '2027-01-14'), 3);
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = 1");
verifier('un séjour annulé ne compte pas', $reservations->sejoursTermines('rakoto@exemple.mg', $jour), 1);

echo "\n--- R10 : meilleureRemise (pas de cumul, égalité → longue durée) ---\n";
verifier('aucune remise', RemiseModel::meilleureRemise(0, 0), ['type' => 'aucune', 'pourcentage' => 0]);
verifier('longue durée seule', RemiseModel::meilleureRemise(10, 0), ['type' => 'longue durée', 'pourcentage' => 10]);
verifier('fidélité seule', RemiseModel::meilleureRemise(0, 8), ['type' => 'fidélité', 'pourcentage' => 8]);
verifier('exemple C : 10 % contre 8 %', RemiseModel::meilleureRemise(10, 8), ['type' => 'longue durée', 'pourcentage' => 10]);
verifier('fidélité plus forte : 5 % contre 8 %', RemiseModel::meilleureRemise(5, 8), ['type' => 'fidélité', 'pourcentage' => 8]);
verifier('égalité 10 % / 10 % : longue durée', RemiseModel::meilleureRemise(10, 10), ['type' => 'longue durée', 'pourcentage' => 10]);

printf("\n%d / %d tests réussis\n", $ok, $total);
exit($ok === $total ? 0 : 1);