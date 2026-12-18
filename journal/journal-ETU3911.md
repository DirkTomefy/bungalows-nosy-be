# Journal de bord individuel

**Nom et prénom :** FIDIMANANA Tsimbina Mitantsoa
**Numéro étudiant :** ETU3911
**Binôme avec :** RAMANANTSALAMA Dirk Tomefy (ETU3948)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h00 | 1 | Controle date (R1) | `7d6d9cc6f35f960da234277fb3ecbd5b80da2052` | | |
| 2 | 18/12 12h23 | 1 | Contrôle de capacité (R3) | `503cca6a0f1e9c6a6f1c42decf7fe191ebb24245` | | |
| 3 | 18/12 12h35 | 1 | Controle de sejour (R4)  | `1cad2cf2c678e64e7d57ad747112de2d311080ca` | | |
| 4 | 18/12 12h35 | 2 | Majoration prix (R5+R6)  | `414fb4f8b406966e42beccaaada94dfc9897f373` | Base 100 000 : Lun 11/01/2027 → 100 000 ; Sam 09/01/2027 → 120 000 ; Ven 07/05/2027 → 144 000 ; Lun 19/07/2027 → 150 000 ; Ven 01/01/2027 → 180 000 ; base 33 333 Ven 07/05/2027 → 48 000 (47 999,52 arrondi)| Oubli de l'arrondi, corrigé |
| 5 | 18/12 14h53 | 1 | Sejour minimal (R8) | `7a2a72fd5ae8e46efb37961bb6d6ac5123e68439` | 10/02 → 12/02/2027 → 1 ; 20/07 → 23/07/2027 → 2 ; 13/07 → 15/07/2027 → 1 (départ exclu) ; 15/09 → 17/09/2027 → 3 ; 20/12 → 24/12/2026 → 3 ; 23/12 → 25/12/2026 → 5 ; 30/12/2026 → 02/01/2027 → 5 ; 05/01 → 08/01/2027 → 3 ; 06/01 → 08/01/2027 → 1 | Fêtes 24/12–01/01 coupées au 31/12 ; haute saison copiée depuis saison (INSERT … SELECT) ; la règle la plus forte s'applique (MAX) |
| 6 | 18/12 15h50 | 3 | Controle de sejour (R4)  | `1cad2cf2c678e64e7d57ad747112de2d311080ca` | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 90ac992dc29b661b21aa04c8b2ea93444d5a7f96 | Le nom disponnibilite controller porte a confusion | 1c7c96f206ae9d44d010f3be83a965d8c8c8661f |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 6a6d8b77128fff26f8ceef529359f7a2fd0d671b |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
