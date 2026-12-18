<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\MajorationModel;

// Base en mémoire avec seed.sql : data/bungalows.sqlite n'est pas utilisée.
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$m = new MajorationModel($db);
$ok = 0;
$total = 0;

function verifier(string $nom, int $obtenu, int $attendu): void
{
    global $ok, $total;
    $total++;
    if ($obtenu === $attendu) {
        $ok++;
        echo "OK     $nom = $obtenu\n";
    } else {
        echo "ECHEC  $nom = $obtenu (attendu $attendu)\n";
    }
}

echo "--- pourcentageSaison ---\n";
verifier('2027-07-15 début haute',      $m->pourcentageSaison('2027-07-15'), 150);
verifier('2027-09-15 fin haute',        $m->pourcentageSaison('2027-09-15'), 150);
verifier('2027-09-16 début moyenne',    $m->pourcentageSaison('2027-09-16'), 120);
verifier('2027-07-14 fin moyenne',      $m->pourcentageSaison('2027-07-14'), 120);
verifier('2027-05-01 début moyenne',    $m->pourcentageSaison('2027-05-01'), 120);
verifier('2027-11-30 fin moyenne',      $m->pourcentageSaison('2027-11-30'), 120);
verifier('2026-12-14 basse',            $m->pourcentageSaison('2026-12-14'), 100);
verifier('2026-12-15 début haute',      $m->pourcentageSaison('2026-12-15'), 150);
verifier('2026-12-31 haute',            $m->pourcentageSaison('2026-12-31'), 150);
verifier('2027-01-05 fin haute',        $m->pourcentageSaison('2027-01-05'), 150);
verifier('2027-01-06 basse',            $m->pourcentageSaison('2027-01-06'), 100);
verifier('2027-04-30 basse',            $m->pourcentageSaison('2027-04-30'), 100);

echo "\n--- pourcentageJour ---\n";
verifier('2027-01-07 jeudi',            $m->pourcentageJour('2027-01-07'), 100);
verifier('2027-01-08 vendredi',         $m->pourcentageJour('2027-01-08'), 120);
verifier('2027-01-09 samedi',           $m->pourcentageJour('2027-01-09'), 120);
verifier('2027-01-10 dimanche',         $m->pourcentageJour('2027-01-10'), 100);
verifier('2027-01-11 lundi',            $m->pourcentageJour('2027-01-11'), 100);

echo "\n--- getPrixNuit (base 100000) ---\n";
verifier('2027-01-11 lundi basse',      $m->getPrixNuit(100000, '2027-01-11'), 100000);
verifier('2027-01-09 samedi basse',     $m->getPrixNuit(100000, '2027-01-09'), 120000);
verifier('2027-05-03 lundi moyenne',    $m->getPrixNuit(100000, '2027-05-03'), 120000);
verifier('2027-05-07 vendredi moyenne', $m->getPrixNuit(100000, '2027-05-07'), 144000);
verifier('2027-07-19 lundi haute',      $m->getPrixNuit(100000, '2027-07-19'), 150000);
verifier('2027-01-01 vendredi haute',   $m->getPrixNuit(100000, '2027-01-01'), 180000);

echo "\n--- getPrixNuit (arrondi) ---\n";
verifier('12347 samedi haute (22224.6)', $m->getPrixNuit(12347, '2027-07-17'), 22225);
verifier('12346 samedi haute (22222.8)', $m->getPrixNuit(12346, '2027-07-17'), 22223);
verifier('33333 vendredi moy (47999.52)',$m->getPrixNuit(33333, '2027-05-07'), 48000);
verifier('10001 samedi basse (12001.2)', $m->getPrixNuit(10001, '2027-01-09'), 12001);

printf("\n%d / %d tests réussis\n", $ok, $total);