<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Dates;
use Bungalows\models\AcompteModel;
use Bungalows\models\BungalowModel;
use Bungalows\models\Disponibilite;
use Bungalows\models\MajorationModel;
use Bungalows\models\PenaliteModel;
use Bungalows\models\ReservationModel;
use Bungalows\models\RemiseModel;
use Bungalows\models\SejourMinimalModel;
use Bungalows\models\TaxeModel;
use PDO;
use PDOException;
use Throwable;

final class ReservationController
{
    private const VERROU_OCCUPE = 'Une autre réservation est en cours, veuillez réessayer.';

    public function __construct(private PDO $db) {}

    /** Route POST /devis : contrôles (R1 à R4, R7), puis devis complet si la demande est acceptable. */
    public function verifier(array $saisie, string $jour): array
    {
        $erreurs = $this->controler($saisie, $jour);
        $devis = $erreurs ? ['lignes' => [], 'detail' => []] : $this->devis($saisie, $jour);

        return [
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $devis['lignes'],
                'detail' => $devis['detail'],
                'reservable' => !$erreurs,
            ],
        ];
    }

    /**
     * Tous les contrôles d'une demande. Retourne la liste des refus (vide si la demande est acceptable).
     * R7 et R2 ne sont contrôlés que si la demande est valide (§2.4) ; les deux refus peuvent s'afficher ensemble.
     */
    public function controler(array $saisie, string $jour): array
    {
        $erreurs = array_values((new ReservationModel($this->db))->valider($saisie, $jour));

        if (!$erreurs) {
            $minimum = (new SejourMinimalModel($this->db))->nuitsMinimum($saisie['arrivee'], $saisie['depart']);
            if (count(Dates::nuits($saisie['arrivee'], $saisie['depart'])) < $minimum) {
                $erreurs[] = "Séjour minimal : $minimum nuits pour ces dates.";
            }
            if (!(new Disponibilite($this->db))
                ->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
                $erreurs[] = 'Bungalow occupé ou fermé sur au moins une nuit de ce séjour.';
            }
        }

        return $erreurs;
    }

    /**
     * R15 : réservation sûre. Les contrôles (dont la disponibilité R2), le calcul du devis et l'insertion
     * se font dans UNE transaction verrouillée dès le début (BEGIN IMMEDIATE). Deux clients simultanés
     * ne peuvent donc pas obtenir le même bungalow : le second attend la fin du premier, puis voit le bungalow occupé.
     * La transaction est toujours fermée : COMMIT si tout va bien, ROLLBACK en cas de refus ou d'exception.
     *
     * Retourne ['ok' => bool, 'id' => ?int, 'erreurs' => [textes], 'net' => int, 'taxe' => int, 'acompte' => int].
     */
    public function reserver(array $saisie, string $jour): array
    {
        $refus = fn (array $erreurs) => ['ok' => false, 'id' => null, 'erreurs' => $erreurs, 'net' => 0, 'taxe' => 0, 'acompte' => 0];

        // Avant toute transaction : il faut savoir qui réserve.
        $manquants = [];
        if ($saisie['nom_client'] === '') {
            $manquants[] = 'Le nom du client est obligatoire pour réserver.';
        }
        if ($saisie['email'] === '') {
            $manquants[] = 'Le courriel du client est obligatoire pour réserver.';
        }
        if ($manquants) {
            return $refus($manquants);
        }

        if (!$this->verrouiller()) {
            return $refus([self::VERROU_OCCUPE]);
        }

        try {
            $erreurs = $this->controler($saisie, $jour);
            if ($erreurs) {
                $this->db->exec('ROLLBACK');
                return $refus($erreurs);
            }

            $devis = $this->devis($saisie, $jour);
            $id = (new ReservationModel($this->db))->insert($saisie + [
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],   // l'acompte est considéré comme versé (§2.4)
                'cree_le' => $jour,             // date du jour simulée, jamais date()
            ]);

            $this->db->exec('COMMIT');
            return ['ok' => true, 'id' => $id, 'erreurs' => [], 'net' => $devis['net'], 'taxe' => $devis['taxe'], 'acompte' => $devis['acompte']];
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');   // toute sortie par exception ferme aussi la transaction
            throw $e;
        }
    }

    /**
     * Route POST /reserver : variables transmises à la page (voir page() dans public/index.php).
     * En cas de refus, la saisie et les refus sont réaffichés ; sinon un message de confirmation.
     */
    public function pageReserver(array $saisie, string $jour): array
    {
        $r = $this->reserver($saisie, $jour);
        if (!$r['ok']) {
            return [
                'saisie' => $saisie,
                'resultat' => ['erreurs' => $r['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false],
                'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
            ];
        }

        return ['message' => ['type' => 'ok', 'texte' => sprintf(
            'Réservation n° %d enregistrée pour %s. Acompte versé : %s (net %s, taxe de séjour %s à payer sur place).',
            $r['id'], $saisie['nom_client'], self::ariary($r['acompte']), self::ariary($r['net']), self::ariary($r['taxe'])
        )]];
    }

    /**
     * R13, R14 : annulation logique, dans une transaction verrouillée comme la réservation.
     * La date d'annulation est $jour (date du jour simulée).
     * Retourne ['ok' => bool, 'erreurs' => [textes], 'penalite' => ?array (voir PenaliteModel::makePenalite)].
     */
    public function annuler(int $id, string $jour): array
    {
        $refus = fn (string $erreur) => ['ok' => false, 'erreurs' => [$erreur], 'penalite' => null];

        if (!$this->verrouiller()) {
            return $refus(self::VERROU_OCCUPE);
        }

        try {
            $reservations = new ReservationModel($this->db);
            $reservation = $reservations->trouver($id);

            $erreur = match (true) {
                Dates::lire($jour) === null => "La date d'annulation n'est pas une date valide (AAAA-MM-JJ).",
                $reservation === null => 'Réservation inconnue.',
                $reservation['statut'] === 'ANNULEE' => 'Cette réservation est déjà annulée.',
                $jour >= $reservation['depart'] => "Séjour terminé : la date d'annulation est égale ou postérieure au départ.",
                default => null,
            };
            if ($erreur !== null) {
                $this->db->exec('ROLLBACK');
                return $refus($erreur);
            }

            $penalite = (new PenaliteModel($this->db))->makePenalite($id, $jour);
            $reservations->marquerAnnulee($id, $penalite['montant'], $penalite['remboursement'], $jour);

            $this->db->exec('COMMIT');
            return ['ok' => true, 'erreurs' => [], 'penalite' => $penalite];
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    /** Route POST /annuler/@id : variables transmises à la page. */
    public function pageAnnuler(int $id, string $jour): array
    {
        $r = $this->annuler($id, $jour);
        if (!$r['ok']) {
            return ['message' => ['type' => 'erreur', 'texte' => 'Annulation refusée : ' . $r['erreurs'][0]]];
        }

        $p = $r['penalite'];
        return [
            'message' => ['type' => 'ok', 'texte' => "Réservation n° $id annulée."],
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Jours avant l\'arrivée', (string) $p['jours_avant']],
                    ["Pénalité ({$p['pourcentage']} % du net)", $p['montant']],
                    ['Déjà versé', $p['verse']],
                    ['Remboursement', $p['remboursement']],
                    ['Reste dû', $p['reste_du']],
                ],
                'detail' => [],
                'reservable' => false,
            ],
        ];
    }

    /**
     * R15 : prend le verrou d'écriture dès le début (BEGIN IMMEDIATE). Retourne faux si une autre
     * connexion le tient encore après le délai d'attente (SQLITE_BUSY) ; toute autre erreur remonte.
     */
    private function verrouiller(): bool
    {
        try {
            $this->db->exec('BEGIN IMMEDIATE');
            return true;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 5) {
                return false;
            }
            throw $e;
        }
    }

    private static function ariary(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }

    /** Calcule le devis (R5, R6, R8 à R12) : lignes affichées, détail nuit par nuit, et montants bruts (net, taxe, acompte). */
    private function devis(array $saisie, string $jour): array
    {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $bungalow = (new BungalowModel($this->db))->findById($saisie['id_bungalow']);
        $majorations = new MajorationModel($this->db);

        // R5, R6 : prix de chaque nuit, puis sous-total
        $detail = [];
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $prix = $majorations->getPrixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        // R8, R9 : les deux remises possibles
        $remises = new RemiseModel($this->db);
        $longueDuree = $remises->pourcentageLongueDuree(count($nuits));
        $hauteSaison = $remises->contientHauteSaison($nuits);
        $termines = (new ReservationModel($this->db))->sejoursTermines($saisie['email'], $jour);
        $fidelite = $remises->pourcentageFidelite($termines, $hauteSaison);

        // R10 : on garde la plus forte (longue durée en cas d'égalité)
        $retenue = RemiseModel::meilleureRemise($longueDuree, $fidelite);
        $montantRemise = RemiseModel::montantRemise($sousTotal, $retenue['pourcentage']);
        $net = $sousTotal - $montantRemise;

        // R11 : taxe de séjour, jamais remisée, payée sur place
        $taxe = (new TaxeModel($this->db))->taxeSejour($saisie['adultes'], count($nuits));
        $total = $net + $taxe;

        // R12 : acompte payé en ligne, calculé sur le net (hors taxe)
        $acompte = (new AcompteModel($this->db))->acompte($net, $saisie['arrivee'], $jour);

        $lignes = [
            ['Nombre de nuits', (string) count($nuits)],
            ['Sous-total', $sousTotal],
            ['Séjours terminés du client', (string) $termines],
            ['Remise longue durée possible', $longueDuree > 0 ? "$longueDuree %" : 'aucune'],
            ['Remise de fidélité possible', $hauteSaison ? 'non applicable (haute saison)' : ($fidelite > 0 ? "$fidelite %" : 'aucune')],
            ['Remise retenue', $retenue['pourcentage'] > 0 ? "{$retenue['type']} {$retenue['pourcentage']} %" : 'aucune'],
            ['Montant de la remise', $montantRemise],
            ['Net', $net],
            ['Taxe de séjour (payée sur place)', $taxe],
            ['Total', $total],
            ['Acompte à verser en ligne', $acompte],
        ];

        return ['lignes' => $lignes, 'detail' => $detail, 'net' => $net, 'taxe' => $taxe, 'acompte' => $acompte];
    }
}