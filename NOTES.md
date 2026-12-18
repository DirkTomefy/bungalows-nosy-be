# Notes du binôme

**Binôme :** Tsimbina Mitantsoa FIDIMANANA (A) et Dirk Tomefy RAMANANTSALAMA (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation : barème et calcul de la pénalité (R13, R14) | Réservation sûre (R9, R15), route d'annulation, `concurrence.php` |

Les relectures croisées sont dans les journaux. Au niveau 3, la personne B a relu `PenaliteModel` de A et corrigé un bogue (voir plus bas) ; l'intégration des deux routes dans le contrôleur a été faite par B.

## Architecture choisie

Les routes de `public/index.php` ne contiennent aucune règle : chacune appelle une méthode de `ReservationController`, qui enchaîne les modèles de `src/models/`. Toutes les classes héritent de `Model` (qui reçoit la connexion `PDO`, ou ouvre la base par défaut). Les pourcentages, seuils et barèmes sont en base (`schema.sql`, `seed.sql`), pas dans le code.

| Classe (`Bungalows\...`) | Rôle |
|---|---|
| `Base`, `Dates` | Fournis : connexion SQLite, outils de dates. |
| `models\Model` | Classe mère : garde la connexion `$db`. |
| `models\BungalowModel` | Lecture des bungalows. |
| `models\ReservationModel` | Contrôles de la demande (R1, R3, R4), nombre de séjours terminés d'un client (R9), insertion, recherche et annulation logique d'une réservation. |
| `models\Disponibilite` | R2 : une requête SQL à paramètres liés compte les réservations `CONFIRMEE` et les fermetures qui ont une nuit en commun avec le séjour. Paramètre `$ignorer` pour ne pas compter une réservation. |
| `models\MajorationModel` | R5, R6 : coefficient de saison, majoration du week-end, prix d'une nuit en entiers ; `estHauteSaison()` est l'unique définition de la haute saison. |
| `models\SejourMinimalModel` | R7 : nombre minimal de nuits (fêtes : 5, haute saison : 3). |
| `models\RemiseModel` | R8 à R10 : remise de longue durée, remise de fidélité, la plus forte des deux, montant arrondi. |
| `models\TaxeModel` | R11 : taxe de séjour (2 000 Ar par adulte, 7 nuits au plus). |
| `models\AcompteModel` | R12 : 30 % du net au millier supérieur, net entier si l'arrivée est dans moins de 7 jours. |
| `models\PenaliteModel` | R13, R14 : pénalité d'annulation, remboursement et reste dû, d'après la table `bareme_penalite`. |
| `Controllers\ReservationController` | `verifier()` (devis), `reserver()` (R15 : contrôles, devis et insertion dans une seule transaction `BEGIN IMMEDIATE`), `annuler()`, et `pageReserver()` / `pageAnnuler()` qui préparent les variables de la page. |

Routes : `POST /devis`, `POST /reserver`, `POST /annuler/@id`, chacune sur une ligne.

Tests : `php tests/NomTest.php`, un fichier par thème (majoration, séjour minimal, remises, taxe, pénalité, réservation, annulation). Ils utilisent une base en mémoire ou un fichier temporaire : `data/bungalows.sqlite` n'est jamais lue. `php concurrence.php` montre la double réservation sans verrou, puis son refus avec `BEGIN IMMEDIATE`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ et arrivée le même jour : Ylang 10 → 14 janvier et 14 → 16 janvier | Accepté : on compare avec `<` et non `<=` | Ylang 16 → 18 janvier accepté (après le séjour de Rasoa Miora, départ le 16) |
| 2 | R2 | Une seule nuit en commun : Ylang 13 → 15 janvier | Refusé (nuit du 13) | Ylang 13 → 15 janvier : refus occupé |
| 3 | R2 | Le séjour demandé englobe une réservation existante : Ylang 12 → 16 janvier | Refusé | Ylang 12 → 16 janvier : refus occupé |
| 4 | R2 | Fermeture : départ le jour du début (27 fév → 1er mars) et arrivée le jour de la fin (8 → 10 mars) | Acceptés, mêmes bornes qu'une réservation | Vanille 27 fév → 1er mars et 8 → 10 mars acceptés ; 2 → 4 mars refusé |
| 5 | R2 | Modifier un séjour existant : la réservation elle-même ne doit pas bloquer son propre séjour | `$ignorer` exclut cette réservation du comptage | Ylang 10 → 12 janvier : occupé, puis libre avec `$ignorer = 3` (réservation de Rakoto) |
| 6 | R1 | Le 30 février : une date invalide ne doit donner qu'un seul refus (§2.4) | Seul le refus de date s'affiche, sans les refus de durée ni de capacité | `curl` Vanille 30 février → 4 mars 2027 : un seul refus |
| 7 | R3 | Deux enfants occupent une place : 2 adultes et 4 enfants dans Vanille (4 places) | Accepté ; avec 5 enfants : refusé (5 places pour 4) | Page : Vanille 10 → 13 février, 2/4 accepté, 2/5 refusé |
| 8 | R7 | Seule la nuit du 24 décembre compte : 23 → 25 décembre | Séjour minimal de 5 nuits, donc refusé ; le jour du départ n'est pas une nuit | `SejourMinimalTest` : 23 → 25 décembre = 5, 20 → 24 décembre = 3 |
| 9 | R9 | Fidélité et haute saison : Faly (5 séjours) du 13 au 18 juillet 2027 | « Non applicable » (une nuit de haute saison suffit), contre « non cumulable » quand une autre remise est plus forte | Exemple E : aucune remise ; exemple D (février) : 8 % |
| 10 | R9 | Séjour terminé : Rakoto a 3 séjours, mais celui de janvier 2027 est futur | Seul un séjour `CONFIRMEE` dont le départ est à la date du jour ou avant compte | Rakoto : 2 séjours au 18/12/2026, 3 au 14/01/2027 (jour du départ) ; un séjour annulé ne compte pas |
| 11 | R12 | Arrivée dans exactement 7 jours, puis 6 jours | 7 jours : 30 % du net ; 6 jours : net entier | Net 1 000 000 Ar, arrivée le 25 puis le 24 décembre 2026 : 300 000 puis 1 000 000 |
| 12 | R14 | Arrivée le 15 juillet (haute saison) et 13 jours avant | Seuils doublés : 70 % (et 30 % pour une arrivée le 14 juillet) | `PenaliteTest` : haute saison 13 jours = 70 %, 14 jours = 30 %, 28 jours = 0 % |
| 13 | R13 | Annulation le jour du départ ou après | Refusée : séjour terminé ; la veille du départ est encore acceptée (100 %) | Réservation n° 4 : annulation le 15 janvier acceptée, le 16 refusée |
| 14 | R15 | Verrou tenu par un autre client pendant la réservation | Refus « Une autre réservation est en cours » au lieu d'une erreur ; la transaction est toujours fermée | `tests/ReservationTest.php` et `concurrence.php` |

## Table de décision de l'annulation

La pénalité est un pourcentage du **net** (R13). Seule la nuit d'arrivée décide de la colonne (R14) : les seuils en jours sont doublés en haute saison, pas les pourcentages. Le barème est dans la table `bareme_penalite`.

| Palier | Jours avant l'arrivée, hors haute saison | Jours avant l'arrivée, haute saison | Pénalité |
|---|---|---|---|
| 1 | 14 ou plus | 28 ou plus | 0 % |
| 2 | 7 à 13 | 14 à 27 | 30 % |
| 3 | 2 à 6 | 4 à 13 | 70 % |
| 4 | 0 ou 1, ou arrivée dépassée | 0 à 3, ou arrivée dépassée | 100 % |

Pénalité = `net × pourcentage / 100`, arrondie à l'ariary le plus proche (0,5 vers le haut). Remboursement = `max(0, versé − pénalité)`. Reste dû = `max(0, pénalité − versé)`. Refus : réservation inconnue, déjà annulée, date d'annulation égale ou postérieure au départ.

Cas de test choisis (une valeur de chaque côté de chaque seuil) :

| Arrivée | Jours avant | Pénalité attendue |
|---|---|---|
| Hors haute saison | 14, 13, 7, 6, 2, 1 | 0 %, 30 %, 30 %, 70 %, 70 %, 100 % |
| Haute saison | 28, 27, 14, 13, 4, 3 | 0 %, 30 %, 30 %, 70 %, 70 %, 100 % |

## Réponses aux questions

1. Deux périodes `[a1, d1[` et `[a2, d2[` se chevauchent si et seulement si `a1 < d2` **et** `a2 < d1`. Les quatre cas du tableau : 10 → 14 et 14 → 16 : `14 < 16` mais `14 < 14` faux, donc non ; les trois autres : les deux comparaisons sont vraies, donc oui.
2. Le départ se fait le matin et l'arrivée l'après-midi : le bungalow est libre la nuit du jour J. Exemple : un client part le 16 janvier à 10 h, le suivant arrive le 16 à 14 h. Refuser cette arrivée ferait perdre une nuit à chaque séjour enchaîné.
3. « Non cumulable » (R10) : la remise existe, mais on ne garde que la plus forte. Exemple C : le client fidèle a droit à 8 %, mais le séjour de 7 nuits donne 10 % ; on applique 10 % et la fidélité est écartée. « Non applicable » (R9) : la condition de la remise n'est pas remplie, elle n'entre même pas dans la comparaison. Exemple E : les nuits du 15, 16 et 17 juillet sont de haute saison, donc pas de fidélité ; avec 5 nuits, pas de remise de longue durée non plus, donc aucune remise.
4. La taxe ne compte que les 7 premières nuits (R11) : 2 adultes × 7 nuits × 2 000 Ar = 28 000 Ar. Sans cette limite, elle serait de 56 000 Ar pour 14 nuits.
5. Seule la **nuit d'arrivée** décide des seuils (R14). Le 14 juillet est de saison moyenne : 13 jours avant, on est dans la tranche « 7 à 13 jours », soit 30 %. Le 15 juillet est de haute saison : les seuils sont doublés et la tranche « 14 à 27 jours » devient celle des 70 %, et 13 jours tombe dans « 4 à 13 jours », soit 70 %. La gérante ne revend pas facilement un bungalow de haute saison : elle demande donc plus tôt une pénalité forte.
6. Un `DELETE` effacerait la trace de l'argent et du client. On perdrait au moins : (1) la pénalité et le remboursement calculés à l'annulation, donc la preuve de ce qui a été payé ou rendu ; (2) la date d'annulation et le fait que ce client avait réservé, utile pour l'historique et les statistiques. Avec le statut `ANNULEE`, la ligne ne bloque plus le bungalow et ne compte plus pour la fidélité (R9), mais l'information reste.
7. Séquence qui produit la double réservation, avec deux clients X et Y et le même bungalow : (1) X vérifie la disponibilité : libre ; (2) Y vérifie : libre aussi, car X n'a encore rien écrit ; (3) X insère sa réservation ; (4) Y insère la sienne. Chaque contrôle était juste, mais le résultat est faux. `BEGIN IMMEDIATE` prend le verrou d'écriture **dès le début** : Y ne peut pas commencer sa transaction tant que X n'a pas fait `COMMIT`. Quand Y démarre enfin, sa vérification voit la réservation de X et le séjour est refusé. Le contrôle et l'insertion forment ainsi une seule étape que personne ne peut interrompre.

## Bogue le plus instructif

**Symptôme :** après l'ajout de l'acompte (R12), `no such table: acompte` sur toute base neuve : la page et plusieurs fichiers de tests plantaient. Chez moi tout fonctionnait.
**Cause :** dans le code généré par l'IA, le `INSERT INTO acompte` était dans `schema.sql` (exécuté en premier) et le `CREATE TABLE acompte` dans `seed.sql` (exécuté ensuite). Mon ancienne base `data/bungalows.sqlite` contenait déjà la table, donc rien ne se voyait.
**Correction :** le `CREATE TABLE` va dans `schema.sql` et le `INSERT` dans `seed.sql`. Je l'ai repéré en testant sur une copie avec une base neuve.
**Leçon :** un test qui lit la vraie base ne prouve rien. Mes tests et ceux de l'autre membre du binôme utilisent maintenant `Base::enMemoire()` avec `seed.sql`.
