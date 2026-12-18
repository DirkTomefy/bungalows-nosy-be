# Journal d'usage de l'IA individuel

**Nom et prénom :** RAMANANTSALAMA Dirk Tomefy
**Numéro étudiant :** ETU3948
**Binôme avec :** FIDIMANANA Tsimbina Mitantsoa (ETU3911)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | 11h10 | Claude, Sonnet | Génération du model + requete SQL de la disponibilite | gardée |  | Lister tous les bungalows disponibles par rapport à une date en fesant une sql à la main | `4e219ba` |
| 1 | 14h | Claude, Sonnet| R8 : relecture de mon code, création de `lignesDevis()` dans le contrôleur | modifiée | appeler le model entre temps pas une requetes sql dans le controller | 6, 7, 13 et 14 nuits | `7695b1f` |
| 2 | 14h30 | Claude , Sonnet 5.5 | R9 : code de la remise de fidélité (table, modèle, comptage des séjours terminés, affichage) | gardée |  | Vérifications faites par l'IA : 26 sur le modèle (seuils 1, 2, 4, 5 séjours ; bornes de la haute saison ; courriel ; séjour annulé), 5 cas dans la page, 23 cas du niveau 1 relancés. À refaire à la main | `1f0034f` |
| 3 | 14h35 | Claude , Sonnet 5.5 | Signaler `round()` dans `getPrixNuit()` (interdit par §1.7) et proposer la version en `intdiv()` | gardée |  | 27 tests de `MajorationTest.php` et 63 comparaisons avec `round()`, sans différence | `5584f83` |
| 4 | 14h50 | DeepSeek | Intégration de R5, R6, R8 à R10 dans `ReservationController` | modifiée | Le code oubliait le sous-total : je l'ai ajouté et corrigé | Vérifié dans l'affichage | `7b57a59` |
| 5 | 15h02 | DeepSeek | `TaxeModel` (R11) et `tests/TaxeTest.php` | gardée |  | `php tests/TaxeTest.php` : 10 sur 10 | `52b9185`, `a3eb313` |
| 6 | vers 15h25 | DeepSeek | `AcompteModel` (R12) : 30 % du net arrondi au millier supérieur, plafonné au net, net entier si l'arrivée est dans moins de 7 jours | modifié | Mettre les pourcentages en base et non hardcodé | Exemples A, B, D, D2, E, F, G, H du TP et cas limites (7 et 6 jours, net minuscule), lancés sur une copie par Claude  | `205e4c3`, `378d2ad` |
| 7 | vers 15h40 | Claude Sonnet 5.5 | Relire le code de la personne A (R5 à R7), comparer à une référence sur 1 096 jours, puis appliquer les corrections (tests en mémoire, une seule définition de la haute saison) | gardée |  | 1 096 jours : 0 différence. Les 4 fichiers de tests passent, aussi avec une base locale vide.  |  |
| 8 | vers 16h30 | Claude, Sonnet 5.5 | R15 et annulation : relire `reserver()` et `PenaliteModel`, ajouter `annuler()` et `POST /annuler/@id`, corriger le pourcentage doublé en haute saison | modfier |  | `AnnulationTest` 29 sur 29, `PenaliteTest` 17 sur 17, `ReservationTest` 27 sur 27, `concurrence.php`. | `c70889c` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
