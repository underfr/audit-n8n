# Plan de test - workflow « Audit qualité du catalogue »

Quatorze tests, tous conformes, couvrent l'API vue par n8n, le scénario nominal, les cas limites et les pannes. Les preuves sont dans [`docs/preuves/`](preuves/).

- **Réel** : vraie API Symfony locale, vrai n8n, données de test du jeu `audit`.
- **Simulé** : la situation est provoquée artificiellement (port faux, mauvais mot de passe, données construites pour le test) ; le comportement de n8n observé est réel.
- Mailpit est un serveur SMTP de test : les mails sont réellement envoyés, mais jamais distribués hors du poste.
- **Banc** : le code du node, tel qu'il est dans l'export, est exécuté avec Node.js hors de n8n.

Statut **OK** : le résultat observé est conforme au résultat attendu. T-N8N-04, 05, 06, 08 et 09 ont été joués par script par un assistant IA (Claude).

## API, du point de vue du compte n8n

Exécutés en ligne de commande le 21/12/2026 ; sortie complète dans [`preuves/api-tests.txt`](preuves/api-tests.txt).

| ID | Objectif | Type | Attendu | Observé | Statut |
| --- | --- | --- | --- | --- | --- |
| T-API-01 | Connexion du compte technique | Réel | 200 et un jeton ; rôle `ROLE_USER` | 200, jeton valable 3 600 s, `ROLE_USER` | OK |
| T-API-02 | Mauvais mot de passe | Réel | 401 | 401 « Invalid credentials. » | OK |
| T-API-03 | Catalogue sans jeton | Réel | 401 | 401 « JWT Token not found » | OK |
| T-API-04 | Catalogue avec jeton | Réel | 200, 36 livres, 7 champs | 200, 36 livres, 11,8 ko en 0,08 s | OK |
| T-API-05 | Écriture refusée au compte n8n | Réel | 403 | 403 « doesn't have ROLE_ADMIN » ; trace de pile exposée (constat AUD-08) | OK |
| T-API-06 | Fichiers de couverture | Réel | 200 pour une image présente, 404 sinon | 200 `audit-dune.svg`, 404 `dracula-couverture.jpg` | OK |

## Workflow n8n

| ID | Objectif | Type | Étapes | Attendu | Observé | Statut | Preuve |
| --- | --- | --- | --- | --- | --- | --- | --- |
| T-N8N-01 | Scénario nominal : règles | Réel | *Execute workflow* | `Appliquer les règles` : 36 livres, 16 signalés, 19 constats, répartition de [`jeu-de-test-qualite.md`](jeu-de-test-qualite.md) | 36 livres, 16 signalés, 19 constats, répartition conforme | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §4 |
| T-N8N-02 | Scénario nominal : rapport | Réel (SMTP de test) | même exécution, ouvrir Mailpit | mail « 19 constats sur 16 livres », tableau de 19 lignes, `constats-AAAA-MM-JJ.csv` | mail reçu ; nom de la pièce jointe d'abord non calculé (`constats-{{ $json.date }}.csv`), corrigé en passant le champ en mode *Expression*, retesté | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §4 |
| T-N8N-04 | Exécution planifiée | Réel | `Schedule Trigger` en *Minutes* 1, publier, attendre 1 min | exécution en mode production dans *Executions*, mail reçu | par script, sur une copie réglée à une minute : 3 exécutions, 3 rapports reçus | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §5 |
| T-N8N-05 | API injoignable | Simulé (port 8001) | `apiUrl` sur le port 8001, publier, attendre 1 min | exécution en échec sur `Se connecter`, mail « ÉCHEC » à `tech@library.test` | par script, sur une copie : échec sur `Se connecter` (« The service refused the connection »), 3 alertes reçues | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §5 |
| T-N8N-06 | Mauvais mot de passe | Simulé (credential faussé) | modifier le mot de passe du credential, exécution planifiée | échec sur `Se connecter` (401), mail « ÉCHEC » | par script, sur une copie : échec sur `Se connecter` (« Authorization failed »), 3 alertes reçues | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §5 |
| T-N8N-08 | Décision du node `If` | Simulé (API factice) | export importé dans un n8n isolé : 2 livres conformes, puis 1 livre sans catégorie | 0 constat : mail « Aucun constat ». 1 constat : rapport complet avec CSV | par script : 0 constat, mail « Aucun constat » à `tech@library.test`, sans pièce jointe ni texte. 1 constat, rapport et CSV à `responsable@library.test` | OK | [`banc-decision.txt`](preuves/banc-decision.txt) |
| T-N8N-09 | Catalogue vide | Simulé, banc | un item vide `[{}]`, puis une liste vide | `Appliquer les règles` échoue : « Catalogue vide ou invalide » | erreur levée dans les deux cas | OK | [`banc-decision.txt`](preuves/banc-decision.txt) |
| T-N8N-10 | Cas limites non signalés | Réel | lire les constats de T-N8N-01 | ni Holly (50 caractères) ni le Guide des nouveautés (daté du jour) | absents du rapport | OK | [`preuves-reproduction.txt`](preuves/preuves-reproduction.txt) §4 |

## Anomalies observées

| Réf. | Test | Anomalie | Traitement | État |
| --- | --- | --- | --- | --- |
| ANO-01 | T-N8N-02 | nom de la pièce jointe non calculé | champ *File Name* passé en mode *Expression* | corrigé, retesté |
| ANO-02 | T-N8N-02 | « The node has issues: From Email / To Email is required » : champs obligatoires vides | champs remplis | corrigé, retesté |
| ANO-03 | T-API-06 | une couverture qui répond autre chose que 200 ou 404 (500, délai dépassé) n'apparaît nulle part dans le rapport | limite acceptée : Q02 est de gravité basse | ouvert, justifié |
| ANO-04 | reproduction | l'export ne correspondait pas à la procédure : noms par défaut, pas de node If | procédure alignée sur l'export, export refait depuis n8n avec le node `If` | corrigé, retesté (T-N8N-08) |
