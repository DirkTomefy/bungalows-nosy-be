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
| 0 | 18/12 10h50 | 1 | Disponibilité (R2) : `models/Disponibilite.php` (une requête SQL), `DisponibiliteController`, route `POST /devis` | `4e219ba` | Date du jour 2026-12-18. Ylang 14→16 janv, 13→15 janv, 12→16 janv : refus occupé. Ylang 16→18 janv : accepté. Vanille 2→4 mars : refus fermeture. Vanille 27 fév→1er mars et 8→10 mars : acceptés. Même séjour avec la réservation ignorée : libre | Départ et arrivée le même jour acceptés (`<` et non `<=`). Seul R2 est contrôlé : R1, R3, R4 viennent de la personne A |
| 1 | | | | | | |
| 2 | | | | | | |
| 3 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `f0a9d2e` (validation R1, R3, R4) |   1) `valider()` n'est pas appelée par `POST /devis`. 2) R3 : `adultes + enfants` au lieu de deux enfants par place, Vanille 2/4 refusé à tort. 3) R1 : `date('Y-m-d')` dans la règle, la date simulée est ignorée. 4) Une date invalide n'est pas le seul refus affiché (§2.4) | 1) `279eddd`. 2) `9f7e8ef`. 3) et 4) : 3d6b5d3b7510e4dd762ec23b2487dc598ea755d6 |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
