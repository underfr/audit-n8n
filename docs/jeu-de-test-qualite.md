# Jeu de test — audit de la qualité des données

Catalogue réaliste de 36 livres pour le workflow n8n (scénario D). Le rapport attendu est connu d'avance : **16 livres avec constat, 20 livres propres, 19 constats**.

Source : [`src/Story/QualityAuditStory.php`](../src/Story/QualityAuditStory.php). Les résumés sont rédigés pour le projet ; les dates suivent la convention du 1er janvier de l'année de publication.

## Charger le jeu

```bash
# Base vide puis chargement : état reproductible pour les tests (supprime TOUS les comptes existants)
symfony console foundry:load-fixtures audit

# Ajout sans rien effacer (à ne lancer qu'une fois : relancé, il duplique les livres)
symfony console foundry:load-fixtures audit --append
```

Les couvertures sont générées dans `public/uploads/images/audit-*.svg` (ignorées par Git).

## Comptes créés

| Compte | Rôle | Usage |
| --- | --- | --- |
| `admin@library.test` | `ROLE_ADMIN` | administration, `POST /api/category` |
| `n8n@library.test` | `ROLE_USER` | compte technique du workflow n8n |
| `claire.martin@`, `hugo.bernard@`, `ines.dubois@`, `lucas.petit@library.test` | `ROLE_USER` | lecteurs fictifs, 8 réservations |

Mot de passe commun : celui de `UserFactory` (données de test uniquement). Il va dans un credential n8n, jamais dans le workflow exporté.

## Constats attendus

| Livre | Auteur | Règles | Piège |
| --- | --- | --- | --- |
| La Peste | Albert Camus | Q01 | `cover` nulle |
| Le Horla | Guy de Maupassant | Q01 | `cover` chaîne vide |
| Dracula | Bram Stoker | Q02 | `dracula-couverture.jpg` répond 404 |
| Les Trois Mousquetaires | Alexandre Dumas | Q03 | aucune catégorie |
| Le Rouge et le Noir | Stendhal | Q01, Q03 | deux anomalies |
| Mort sur le Nil | Agatha Christie | Q04 | résumé « À compléter. » |
| Carrie | Stephen King | Q04 | résumé de 49 caractères |
| Notre-Dame de Paris | Victor Hugo | Q05 | résumé coupé à 255 caractères |
| L’Institut | Stephen King | Q06 | 2091 au lieu de 2019 |
| La Ferme des animaux | George Orwell | Q07 | 1045 au lieu de 1945 |
| L’Étranger | Albert Camus | Q08 | paire avec la ligne suivante |
| l'etranger | `albert camus ` | Q08 | casse, accent, apostrophe droite, espace final |
| Le Petit Prince (×2) | Antoine de Saint-Exupéry | Q08 | doublon exact, 2 livres |
| Les Fleurs du mal | (espaces) | Q09 | auteur vide après `trim` |
| Vingt mille lieues sous les mers | Jules Verne | Q01, Q03, Q04 | résumé « TODO » |

Par règle : Q01 ×4, Q02 ×1, Q03 ×3, Q04 ×3, Q05 ×1, Q06 ×1, Q07 ×1, Q08 ×4, Q09 ×1.

## Cas limites qui ne doivent PAS être signalés

| Livre | Ce qu'il vérifie |
| --- | --- |
| Holly (Stephen King) | résumé d'exactement 50 caractères : seuil Q04 non atteint |
| Guide des nouveautés de la médiathèque | publié à la date du jour : pas une date future (Q06) |

Les 18 autres livres sont propres : couverture existante, au moins une catégorie, résumé complet, date plausible.
