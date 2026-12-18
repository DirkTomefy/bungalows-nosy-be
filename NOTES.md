# Notes du binôme

**Binôme :** Tsimbina Mitantsoa FIDIMANANA (A) et Dirk Tomefy RAMANANTSALAMA (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `models/Disponibilite` (`Bungalows\models`) | R2 : une requête SQL à paramètres liés compte les réservations `CONFIRMEE` et les fermetures qui ont une nuit en commun avec le séjour. `estLibre()` vaut vrai si le compte est 0. Paramètre facultatif `$ignorer` : id d'une réservation à ne pas compter (modification d'un séjour). |
| `Controllers/DisponibiliteController` | Reçoit la saisie du formulaire, appelle `Disponibilite` et renvoie à la page les variables `saisie` et `resultat`. Aucune règle de gestion dans la route. |

La route `POST /devis` de `public/index.php` reste courte : elle appelle le contrôleur puis `page()`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ et arrivée le même jour : Ylang 10 → 14 janvier et 14 → 16 janvier | Accepté : on compare avec `<` et non `<=` | Ylang 16 → 18 janvier accepté (après le séjour de Rasoa Miora, départ le 16) |
| 2 | R2 | Une seule nuit en commun : Ylang 13 → 15 janvier | Refusé (nuit du 13) | Ylang 13 → 15 janvier : refus occupé |
| 3 | R2 | Le séjour demandé englobe une réservation existante : Ylang 12 → 16 janvier | Refusé | Ylang 12 → 16 janvier : refus occupé |
| 4 | R2 | Fermeture : départ le jour du début (27 fév → 1er mars) et arrivée le jour de la fin (8 → 10 mars) | Acceptés, mêmes bornes qu'une réservation | Vanille 27 fév → 1er mars et 8 → 10 mars acceptés ; 2 → 4 mars refusé |
| 5 | R2 | Modifier un séjour existant : la réservation elle-même ne doit pas bloquer son propre séjour | `$ignorer` exclut cette réservation du comptage | Ylang 10 → 12 janvier : occupé, puis libre avec `$ignorer = 3` (réservation de Rakoto) |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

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
