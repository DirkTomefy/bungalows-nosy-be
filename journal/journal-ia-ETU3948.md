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
| 1 | vers 14h | Claude, Sonnet| R8 : relecture de mon code, création de `lignesDevis()` dans le contrôleur | modifiée | appeler le model entre temps pas une requetes sql dans le controller | 6, 7, 13 et 14 nuits | `7695b1f` |
| 2 | vers 14h30 | Claude Code, Sonnet 5.5 | R9 : code de la remise de fidélité (table, modèle, comptage des séjours terminés, affichage) | gardée |  | Vérifications faites par l'IA : 26 sur le modèle (seuils 1, 2, 4, 5 séjours ; bornes de la haute saison ; courriel ; séjour annulé), 5 cas dans la page, 23 cas du niveau 1 relancés. À refaire à la main | à compléter |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
