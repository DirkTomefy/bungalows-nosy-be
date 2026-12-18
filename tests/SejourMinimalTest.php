<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\SejourMinimalModel;

// Base en mémoire avec seed.sql : data/bungalows.sqlite n'est pas utilisée.
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$m = new SejourMinimalModel($db);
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

echo "--- nuitsMinimumNuit ---\n";
verifier('2027-02-10 basse',             $m->nuitsMinimumNuit('2027-02-10'), 1);
verifier('2027-07-14 moyenne',           $m->nuitsMinimumNuit('2027-07-14'), 1);
verifier('2027-07-15 haute',             $m->nuitsMinimumNuit('2027-07-15'), 3);
verifier('2026-12-23 haute',             $m->nuitsMinimumNuit('2026-12-23'), 3);
verifier('2026-12-24 fêtes + haute',     $m->nuitsMinimumNuit('2026-12-24'), 5);
verifier('2027-01-01 fêtes + haute',     $m->nuitsMinimumNuit('2027-01-01'), 5);
verifier('2027-01-02 haute',             $m->nuitsMinimumNuit('2027-01-02'), 3);
verifier('2027-01-06 basse',             $m->nuitsMinimumNuit('2027-01-06'), 1);

echo "\n--- nuitsMinimum (séjour) ---\n";
verifier('10/02 → 12/02/2027 basse',            $m->nuitsMinimum('2027-02-10', '2027-02-12'), 1);
verifier('20/07 → 23/07/2027 haute',            $m->nuitsMinimum('2027-07-20', '2027-07-23'), 3);
verifier('13/07 → 15/07/2027 départ exclu',     $m->nuitsMinimum('2027-07-13', '2027-07-15'), 1);
verifier('14/07 → 16/07/2027 1 nuit haute',     $m->nuitsMinimum('2027-07-14', '2027-07-16'), 3);
verifier('15/09 → 17/09/2027 dernière haute',   $m->nuitsMinimum('2027-09-15', '2027-09-17'), 3);
verifier('16/09 → 20/09/2027 moyenne',          $m->nuitsMinimum('2027-09-16', '2027-09-20'), 1);
verifier('10/12 → 14/12/2026 basse',            $m->nuitsMinimum('2026-12-10', '2026-12-14'), 1);
verifier('12/12 → 16/12/2026 1 nuit haute',     $m->nuitsMinimum('2026-12-12', '2026-12-16'), 3);
verifier('20/12 → 24/12/2026 départ le 24',     $m->nuitsMinimum('2026-12-20', '2026-12-24'), 3);
verifier('23/12 → 25/12/2026 nuit du 24',       $m->nuitsMinimum('2026-12-23', '2026-12-25'), 5);
verifier('30/12/2026 → 02/01/2027 nouvel an',   $m->nuitsMinimum('2026-12-30', '2027-01-02'), 5);
verifier('01/01 → 02/01/2027 nuit du 1er',      $m->nuitsMinimum('2027-01-01', '2027-01-02'), 5);
verifier('02/01 → 04/01/2027 haute',            $m->nuitsMinimum('2027-01-02', '2027-01-04'), 3);
verifier('05/01 → 08/01/2027 1 nuit haute',     $m->nuitsMinimum('2027-01-05', '2027-01-08'), 3);
verifier('06/01 → 08/01/2027 basse',            $m->nuitsMinimum('2027-01-06', '2027-01-08'), 1);

printf("\n%d / %d tests réussis\n", $ok, $total);