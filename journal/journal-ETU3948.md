# Journal de bord individuel

**Nom et prénom :** RAMANANTSALAMA Dirk Tomefy
**Numéro étudiant :** ETU3948
**Binôme avec :** FIDIMANANA Tsimbina Mitantsoa (ETU3911)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 10h50 | 1 | Disponibilité (R2) : `models/Disponibilite.php` (une requête SQL), `DisponibiliteController`, route `POST /
| 5 | 18/12 13h25 | 2 | Réponses aux questions 3 et 4 | `cfcf13a` | Exemples C, E et F de l'énoncé |  |
| 6 | 18/12 13h32 | 1 | Refus d'un nombre d'enfants négatif | `a4d016c` | Vanille 2/-1 : refus. Vanille 2/0 : accepté |  |
| 7 | 18/12 13h51 | 2 | Remise de longue durée (R8) : table `remise_duree` (`52fa693`, `fc745ba`) et `RemiseModel` | `8daac04` | 6 nuits : 0 %. 7 et 13 nuits : 10 %. 14 nuits : 15 %. Montants des exemples B (133 200) et F (555 000) | Nouvelle table : supprimer `data/bungalows.sqlite` avant de lancer |
| 8 | 18/12 13h57 | 2 | Affichage du nombre de nuits et de la remise (R8) dans la page, fonction `lignesDevis()` | `7695b1f` | Vanille 8→14 fév : aucune, 8→15 fév : 10 %. Baobab 1er→14 mars : 10 %, 1er→15 mars : 15 % | Montant pas encore affiché : attend le prix des nuits (R5, R6) de la personne A |
| 9 | 18/12 14h28 | 2 | Remise de fidélité (R9) : table `remise_fidelite`, `RemiseModel::pourcentageFidelite()` et `contientHauteSaison()`, `ReservationModel::sejoursTermines()`, affichage dans `lignesDevis()` | `1f0034f` | Date du jour 2026-12-18, Vanille 8→13 fév : Faly 5 séjours, 8 % ; Rakoto 2 séjours (celui de janvier 2027 est futur), 5 % ; inconnu 0 %. Vanille 13→18 juil, Faly : non applicable (haute saison). Courriel avec espaces et majuscules : même client | Nouvelle table : supprimer `data/bungalows.sqlite`. Séjour annulé non compté. R10 pas encore fait |
| 10 | 18/12 14h42 | 2 | Remise retenue (R10) : `RemiseModel::meilleureRemise()`, la plus forte des deux, longue durée en cas d'égalité | `d7bbc33` | `tests/RemiseTest.php` : aucune remise, longue durée seule, fidélité seule, fidélité plus forte, longue durée plus forte, égalité | Non cumulable : on ne garde qu'une remise |
| 11 | 18/12 14h50 | 2 | Intégration dans la page (R5, R6, R8 à R10) : prix de chaque nuit, sous-total, remise retenue, montant de la remise, net | `7b57a59` | Vérifié dans l'affichage | Le code généré oubliait le sous-total, je l'ai ajouté et corrigé moi-même |
| 12 | 18/12 15h07 | 2 | Taxe de séjour (R11) : table `taxe_sejour` (`16c0c24`), `TaxeModel::taxeSejour()` (`52b9185`), intégration dans le contrôleur (`f07653b`), `tests/TaxeTest.php` | `a3eb313` | `php tests/TaxeTest.php` : 10 sur 10. Exemples A (12 000), B (28 000), D (30 000), F (28 000), G (28 000), H (24 000) ; 8e nuit non comptée ; enfants exonérés ; barème modifié en base | Barème lu en base (2 000 Ar, 7 nuits). Nouvelle table : supprimer `data/bungalows.sqlite` |
| 13 | 18/12 15h28 | 2 | Acompte (R12) : table `acompte` et `AcompteModel::acompte()` (`205e4c3`), intégration dans le contrôleur (`378d2ad`) | `378d2ad` | Exemples du TP : A (184 000), B (360 000), D (259 000), D2 (267 000), E (405 000), F (944 000), G (net entier, arrivée dans moins de 7 jours : 2 340 000), H (519 000). Arrivée dans 7 jours : 30 %, dans 6 jours : net entier. Acompte plafonné au net | Les lignes SQL de la table `acompte` étaient dans le mauvais fichier (voir le bogue) |
| 14 | 15h44 | 2 | Relecture croisée du niveau 2 (R5 à R7) et corrections : tests sur base en mémoire, `MajorationModel::estHauteSaison()` utilisée par `RemiseModel` et `SejourMinimalModel`, ligne `HAUTE` retirée de `seed.sql` | `b231b03` | Les 4 fichiers de tests : 27, 41, 23 et 10 sur 10, aussi avec une base locale vide. Vanille 24→27 déc 2027 : refus 5 nuits. 14→16 juil : refus 3 nuits. 20→23 déc : accepté | Mon code (`contientHauteSaison`) dupliquait la haute saison : corrigé |
| 15 | 18/12 16h31 | 3 | Réservation sûre (R15) : `reserver()` dans une transaction `BEGIN IMMEDIATE`, `concurrence.php`, `tests/ReservationTest.php`, route `POST /reserver`. Annulation : `annuler()`, route `POST /annuler/@id`, correction de `PenaliteModel` (pourcentage doublé en haute saison) | `c70889c` | `tests/ReservationTest.php` 27 sur 27, `tests/PenaliteTest.php` 17 sur 17. `php concurrence.php` : double réservation sans verrou, aucune avec `BEGIN IMMEDIATE`. Annulations de l'énoncé : Rakoto 27/12, 3/01, 5/01 ; Vanille août 2027 : 13/07, 28/07, 6/08, 7/08 | Le pourcentage de pénalité était multiplié par 2 en haute saison (140 %, 200 %) : seuls les seuils de jours sont doublés |
| 16 | 18/12 17h00 | 3 | `tests/AnnulationTest.php` | gardée | `tests/AnnulationTest.php` : 29 sur 29 (21 sur 29 si on remet le `* 2`) |  |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `f0a9d2e` (validation R1, R3, R4) |   1) `valider()` n'est pas appelée par `POST /devis`. 2) R3 : `adultes + enfants` au lieu de deux enfants par place, Vanille 2/4 refusé à tort. 3) R1 : `date('Y-m-d')` dans la règle, la date simulée est ignorée. 4) Une date invalide n'est pas le seul refus affiché (§2.4) | 1) `279eddd`. 2) `9f7e8ef`. 3) et 4) : `3d6b5d3` |
| 2 | `414fb4f` (prix d'une nuit, R5 et R6), `9e28f59` (séjour minimal, R7) | Relecture avec Claude . Code correct : 1 096 jours comparés à une référence écrite d'après l'énoncé, 0 différence. 1) Ses tests lisent `data/bungalows.sqlite` : ils échouent avec une ancienne base, utiliser `Base::enMemoire()` et `seed.sql`. 2) La haute saison était copiée dans `sejour_minimal` par le seed : une seule définition, `MajorationModel::estHauteSaison()`. 3) Messages de commit en anglais avec fautes (`feat:`, « journat ») : le TP demande une phrase courte en français | 1) et 2) : `b231b03` |
| 3 | `e456913` (pénalité d'annulation, R13 et R14) | Relecture avec Claude. 1) `PenaliteModel` multipliait le pourcentage par 2 en haute saison : 140 % et 200 % au lieu de 70 % et 100 % (`PenaliteTest` : 12 sur 17). 2) `PenaliteTest` lisait la vraie base. 3) La table `penalite` n'est jamais remplie : le résultat est enregistré dans `reservation`, comme le demande le TP | 1) et 2) : `c70889c`. 3) : table gardée, non utilisée |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 6a6d8b77128fff26f8ceef529359f7a2fd0d671b |
| 2 | `niveau-2` | bea19f59d4daef163a08d148eae5702ede51ec78 |
| 3 | `niveau-3` | 574b5f1606ec133973f6122b38385b31057aaf67 |
