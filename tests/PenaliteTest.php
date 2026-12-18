<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\PenaliteModel;

// Base en mémoire avec seed.sql : data/bungalows.sqlite n'est pas utilisée.
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$db->beginTransaction();

function reservation(PDO $db, string $arrivee, string $depart, int $net, int $verse): int
{
    $stmt = $db->prepare(
        "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart,
                                  adultes, enfants, net, taxe, verse, cree_le)
         VALUES ((SELECT MIN(id) FROM bungalow), 'Test', 'test@example.com', :arrivee, :depart,
                 1, 0, :net, 0, :verse, '2026-12-18 00:00:00')"
    );
    $stmt->execute([':arrivee' => $arrivee, ':depart' => $depart, ':net' => $net, ':verse' => $verse]);
    return (int) $db->lastInsertId();
}

$ok = 0;
$total = 0;

function verifier(string $nom, array $p, int $pct, int $montant, int $remb, int $reste): void
{
    global $ok, $total;
    $total++;
    $obtenu = "{$p['jours_avant']} j, {$p['pourcentage']} %, pénalité {$p['montant']}, remb. {$p['remboursement']}, reste dû {$p['reste_du']}";
    if ($p['pourcentage'] === $pct && $p['montant'] === $montant
        && $p['remboursement'] === $remb && $p['reste_du'] === $reste) {
        $ok++;
        echo "OK     $nom : $obtenu\n";
    } else {
        echo "ECHEC  $nom : $obtenu (attendu $pct %, $montant, $remb, $reste)\n";
    }
}

$m = new PenaliteModel($db);

// Arrivée hors haute saison : 10/03/2027, net 100 000, versé 30 000
$basse = reservation($db, '2027-03-10', '2027-03-13', 100000, 30000);

echo "--- Arrivée hors haute saison (10/03/2027, net 100 000, versé 30 000) ---\n";
verifier('20/02 (18 j)',      $m->makePenalite($basse, '2027-02-20'), 0,   0,      30000, 0);
verifier('24/02 (14 j)',      $m->makePenalite($basse, '2027-02-24'), 0,   0,      30000, 0);
verifier('25/02 (13 j)',      $m->makePenalite($basse, '2027-02-25'), 30,  30000,  0,     0);
verifier('03/03 (7 j)',       $m->makePenalite($basse, '2027-03-03'), 30,  30000,  0,     0);
verifier('04/03 (6 j)',       $m->makePenalite($basse, '2027-03-04'), 70,  70000,  0,     40000);
verifier('08/03 (2 j)',       $m->makePenalite($basse, '2027-03-08'), 70,  70000,  0,     40000);
verifier('09/03 (1 j)',       $m->makePenalite($basse, '2027-03-09'), 100, 100000, 0,     70000);
verifier('10/03 (0 j)',       $m->makePenalite($basse, '2027-03-10'), 100, 100000, 0,     70000);
verifier('12/03 (dépassée)',  $m->makePenalite($basse, '2027-03-12'), 100, 100000, 0,     70000);

// Arrivée en haute saison : 01/08/2027, net 100 000, versé 30 000
$haute = reservation($db, '2027-08-01', '2027-08-05', 100000, 30000);

echo "\n--- Arrivée en haute saison (01/08/2027, net 100 000, versé 30 000) ---\n";
verifier('04/07 (28 j)',      $m->makePenalite($haute, '2027-07-04'), 0,   0,      30000, 0);
verifier('05/07 (27 j)',      $m->makePenalite($haute, '2027-07-05'), 30,  30000,  0,     0);
verifier('18/07 (14 j)',      $m->makePenalite($haute, '2027-07-18'), 30,  30000,  0,     0);
verifier('19/07 (13 j)',      $m->makePenalite($haute, '2027-07-19'), 70,  70000,  0,     40000);
verifier('28/07 (4 j)',       $m->makePenalite($haute, '2027-07-28'), 70,  70000,  0,     40000);
verifier('29/07 (3 j)',       $m->makePenalite($haute, '2027-07-29'), 100, 100000, 0,     70000);

echo "\n--- Remboursement et arrondi ---\n";
// Versé 50 000 > pénalité 30 000 : remboursement 20 000
$rembourse = reservation($db, '2027-03-10', '2027-03-13', 100000, 50000);
verifier('versé > pénalité',  $m->makePenalite($rembourse, '2027-02-28'), 30, 30000, 20000, 0);

// Net 33 335 × 30 % = 10 000,5 → 10 001
$arrondi = reservation($db, '2027-03-10', '2027-03-13', 33335, 0);
verifier('arrondi 10 000,5',  $m->makePenalite($arrondi, '2027-02-28'), 30, 10001, 0, 10001);

$db->rollBack();

printf("\n%d / %d tests réussis\n", $ok, $total);