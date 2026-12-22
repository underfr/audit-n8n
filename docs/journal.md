# Journal de bord du binôme

Une ligne par séance ou par décision. Driver = celui qui tient le clavier ; Navigator = celui qui relit, vérifie et note.

| Date | Driver | Navigator | Fait | Décision ou difficulté |
| --- | --- | --- | --- | --- |
| 21/12 | Loïck | Yaelle | installation de n8n 3.6.8 en Docker sur chaque poste | erreur « secure cookie » dans Safari : conteneur relancé avec `N8N_SECURE_COOKIE=false`, constat AUD-01 |
| 21/12 | Loïck | Yaelle | choix du scénario D (audit de la qualité des données), procédure du binôme | règles Q01 à Q09 et leur gravité fixées avant de construire |
| 21/12 | Loïck | Yaelle | API REST (API Platform) et authentification JWT reprises du dépôt du formateur, adaptées à nos entités (PR #1) | routes non sécurisées du dépôt d'origine non reprises (CRUD utilisateurs, création de catégorie ouverte) |
| 21/12 | Loïck | Yaelle | jeu de test de 36 livres avec anomalies connues (PR #2) | résultat attendu fixé d'avance : 16 signalés, 19 constats |
| 21/12 | Loïck | Yaelle | workflow : connexion, lecture, couvertures, règles, rapport, envoi, planification, alerte | un seul node Code pour les 9 règles au lieu de 4 nodes : un node exécuté par livre ne sort qu'un item, et un node vide arrête la branche |
| 21/12 | Loïck | Yaelle | tests T-N8N-01 et T-N8N-02 | ANO-01 nom de pièce jointe non calculé, ANO-02 champs *From/To* vides : corrigés et retestés |
| 21/12 | Loïck | Yaelle | export assaini, procédure de reproduction, plan de test, auto-audit | AUD-11 trouvé en vérifiant une hypothèse : une exécution manquée n'est pas rattrapée par défaut |
| 22/12 | Loïck | Yaelle | reproduction sur un second poste, relecture des exports, export refait avec le node `If`, audit et dossier | résultat attendu à la cinquième exécution, après 8 blocages ou écarts : procédure corrigée et alignée sur l'export |

## Usage de l'IA

Un assistant d'IA (Claude, d'Anthropic) a servi à expliquer n8n, relever les preuves, rejouer la procédure par script et relire les exports. Chaque proposition a été vérifiée : options vérifiées sur l'instance 3.6.8, sources officielles consultées.
