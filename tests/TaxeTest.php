<?php
declare(strict_types=1);

// Lancer : php tests/TaxeTest.php   (base en mémoire, avec seed.sql : data/bungalows.sqlite n'est pas utilisée)
require_once __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\TaxeModel;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$taxes = new TaxeModel($db);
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

echo "--- R11 : taxeSejour (2 000 Ar par adulte et par nuit, 7 nuits au plus) ---\n";
verifier('A : 2 adultes, 3 nuits', $taxes->taxeSejour(2, 3), 12000);
verifier('B : 2 adultes, 7 nuits (limite exacte)', $taxes->taxeSejour(2, 7), 28000);
verifier('2 adultes, 8 nuits (8e nuit non comptée)', $taxes->taxeSejour(2, 8), 28000);
verifier('D : 3 adultes (+1 enfant exonéré), 5 nuits', $taxes->taxeSejour(3, 5), 30000);
verifier('F : 2 adultes, 14 nuits (7 comptées)', $taxes->taxeSejour(2, 14), 28000);
verifier('G : 2 adultes, 10 nuits', $taxes->taxeSejour(2, 10), 28000);
verifier('H : 2 adultes (+2 enfants exonérés), 6 nuits', $taxes->taxeSejour(2, 6), 24000);
verifier('1 adulte, 1 nuit', $taxes->taxeSejour(1, 1), 2000);
verifier('1 adulte, 30 nuits (maximum R4)', $taxes->taxeSejour(1, 30), 14000);

echo "\n--- Barème lu en base ---\n";
$db->exec('UPDATE taxe_sejour SET montant_par_adulte = 3000, max_nuits = 5 WHERE id = 1');
verifier('après changement (3 000 Ar, 5 nuits) : 2 adultes, 7 nuits', $taxes->taxeSejour(2, 7), 30000);

printf("\n%d / %d tests réussis\n", $ok, $total);
exit($ok === $total ? 0 : 1);