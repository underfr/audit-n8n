# Reproduire le workflow n8n « Audit qualité du catalogue »

Chaque lundi à 8 h, le workflow lit le catalogue de la Symfony Library par son API REST, applique 9 règles de qualité (Q01 à Q09) et envoie un rapport HTML avec un CSV en pièce jointe. Un second workflow prévient l'équipe technique si l'audit échoue.

Résultat attendu avec le jeu de test : **36 livres contrôlés, 16 signalés, 19 constats**.

Procédure testée les 21 et 22/12/2026 sur deux postes, avec les versions ci-dessous. Comptez environ 35 minutes.

## 1. Prérequis

| Outil | Version testée | Rôle |
| --- | --- | --- |
| PHP | 8.5.12 (8.4 minimum), `memory_limit` de 512 Mo en ligne de commande | application Symfony 8.1 |
| Composer | 2.x | dépendances PHP |
| Symfony CLI | 5.22.2 | serveur web local |
| MySQL | 8.4.3 | base de l'application |
| Docker Desktop | moteur 29.10.1 | n8n et Mailpit |
| n8n | 3.6.8 (image `docker.n8n.io/n8nio/n8n:3.6.8`) | moteur du workflow |
| Mailpit | image `axllent/mailpit` (service `mailer` du `compose.override.yaml`) | serveur SMTP de test |

PHP en ligne de commande est souvent limité à 128 Mo : `composer install` échoue alors au `cache:clear`. `php --ini` indique le fichier `php.ini` où passer `memory_limit` à `512M`.

Aucun accès SQL n'est nécessaire côté n8n : il ne passe que par l'API.

## 2. Préparer l'application Symfony

```bash
git clone https://github.com/underfr/audit-n8n.git && cd audit-n8n
composer install
```

Créez `.env.local` avec votre base MySQL :

```dotenv
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/app?serverVersion=8.4.3&charset=utf8mb4"
```

```bash
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate -n
symfony console foundry:load-fixtures audit --append  # jeu de test : 36 livres, 6 comptes (base neuve)
symfony console lexik:jwt:generate-keypair            # clés JWT, une fois par poste (non versionnées)
symfony console tailwind:build                        # CSS des pages, nécessaire aux tests PHPUnit
symfony server:list                                   # le port 8000 doit être libre
symfony server:start -d --no-tls --port=8000          # http://127.0.0.1:8000
docker compose up -d mailer                           # Mailpit : SMTP 1025, boîte http://localhost:8025
```

Le jeu de test et les constats attendus livre par livre sont décrits dans [`docs/jeu-de-test-qualite.md`](../docs/jeu-de-test-qualite.md). Le mot de passe des comptes de test est celui de [`src/Factory/UserFactory.php`](../src/Factory/UserFactory.php).

**Vérification** : l'API doit refuser une lecture sans jeton.

```bash
curl -s http://127.0.0.1:8000/api/books
# {"code":401,"message":"JWT Token not found"}
```

## 3. Lancer n8n

```bash
docker volume create n8n_data
docker run -d --name n8n -p 5678:5678 -e GENERIC_TIMEZONE=Europe/Paris -e TZ=Europe/Paris -e N8N_ENFORCE_SETTINGS_FILE_PERMISSIONS=true -v n8n_data:/home/node/.n8n docker.n8n.io/n8nio/n8n:3.6.8
```

Ouvrez http://localhost:5678 dans Chrome ou Firefox et créez le compte propriétaire. Avec Safari, ou par l'adresse IP du poste, n8n affiche une erreur de cookie sécurisé : voir le diagnostic en fin de page.

**L'API doit être joignable depuis n8n** :

| Mode | `apiUrl` à mettre dans `Config` | Lancement de Symfony | Vérifié |
| --- | --- | --- | --- |
| HTTP local, recommandé | `http://host.docker.internal:8000` | `symfony server:start -d --no-tls --port=8000` | second poste, 22/12 |
| HTTPS local | `https://host.docker.internal:8000` (valeur de l'export) | `symfony serve -d` | premier poste, 21/12 |
| n8n sur une autre machine | `https://<IP du poste>:8000` | `symfony serve -d --allow-all-ip` | non testé |

## 4. Importer les deux workflows

Importez **d'abord l'alerte**, pour pouvoir la sélectionner ensuite dans le workflow principal.

1. *Overview* → *Create workflow* → menu `⋯` → *Import from File…* → [`audit-qualite-alerte.json`](audit-qualite-alerte.json). Enregistrez.
2. Même chose dans un nouveau workflow avec [`audit-qualite.json`](audit-qualite.json). Enregistrez.

En ligne de commande, sur une instance Docker locale (attention : un workflow existant avec le même identifiant est écrasé) :

```bash
docker cp n8n/audit-qualite-alerte.json n8n:/tmp/ && docker cp n8n/audit-qualite.json n8n:/tmp/
docker exec -u node n8n n8n import:workflow --input=/tmp/audit-qualite-alerte.json
docker exec -u node n8n n8n import:workflow --input=/tmp/audit-qualite.json
```

Les exports ne contiennent aucun secret : les credentials n'y figurent que par leur nom. Il faut donc les recréer.

## 5. Recréer les deux credentials

Dans un node qui en a besoin, champ du credential → *Create new credential*.

| Credential | Type | Réglages | Utilisé par |
| --- | --- | --- | --- |
| `Custom Auth account` | *Custom Auth* | JSON ci-dessous | `Se connecter` |
| `SMTP account` | *SMTP* | Host `host.docker.internal` (ou l'IP du poste), Port `1025`, SSL/TLS désactivé, User et Password vides (ou `n8n`) | `Mailpit Local`, et `Send an Email` dans les deux workflows |

```json
{ "body": { "username": "n8n@library.test", "password": "<mot de passe de src/Factory/UserFactory.php>" } }
```

Le compte `n8n@library.test` n'a que `ROLE_USER` : il peut lire le catalogue mais pas écrire (un `POST /api/category` lui renvoie 403).

## 6. Régler `Config`

Le node `Config` est le seul à modifier après un import.

| Champ | Valeur | Rôle |
| --- | --- | --- |
| `apiUrl` | voir le tableau de l'étape 3 | adresse de l'API et des images |
| `resumeMin` | `50` | longueur minimale d'un résumé (Q04) |
| `anneeMin` | `1450` | année de publication plausible la plus ancienne (Q07) |
| `destinataire` | `responsable@library.test` | adresse du rapport |

## 7. Rebrancher et publier

1. Sélectionnez le bon credential dans les quatre nodes du tableau de l'étape 5.
2. Workflow principal : `⋯` → *Settings* → *Error Workflow* → `Audit qualité - alerte` → *Save*.
3. Publiez **l'alerte** (bouton *Publish*) : n8n ne lance pas un workflow d'erreur non publié.
4. Publiez le workflow principal.

## 8. Vérifier

Ouvrez le workflow principal et cliquez sur *Execute workflow*.

| Node | Sortie attendue |
| --- | --- |
| `Se connecter` | 1 item `{ "token": "eyJ…" }` |
| `Lire le catalogue` | 36 items, un par livre |
| `Vérifier la couverture` | 36 items avec un `statusCode` ; 404 pour Dracula (`dracula-couverture.jpg`) |
| `Appliquer les règles` | 1 item : `nbLivres` 36, `nbSignales` 16, `nbConstats` 19 ; `parRegle` Q01 4, Q02 1, Q03 3, Q04 3, Q05 1, Q06 1, Q07 1, Q08 4, Q09 1 |
| `Mailpit Local` | mail dans http://localhost:8025 : tableau de 19 lignes, pièce jointe `constats-AAAA-MM-JJ.csv` |

Une exécution manuelle ne déclenche jamais le workflow d'alerte. Pour le tester, voir T-N8N-05 dans le [plan de test](../docs/plan-de-test.md).

## 9. Rôle des nodes

Le déroulé complet, erreurs comprises, est dans le [diagramme d'activité](../docs/diagramme-activite.svg).

| Node | Type | Rôle |
| --- | --- | --- |
| `When clicking ‘Execute workflow’` | Manual Trigger | exécution à la demande, pour les tests |
| `Schedule Trigger` | Schedule Trigger | exécution automatique le lundi à 8 h (heure du conteneur, lancé en Europe/Paris) |
| `Config` | Edit Fields (Set) | URL de l'API, seuils, destinataire |
| `Se connecter` | HTTP Request `POST /api/login_check` | obtient un jeton JWT valable 1 h |
| `Lire le catalogue` | HTTP Request `GET /api/books` | lit les livres (3 essais, sortie même vide) |
| `Vérifier la couverture` | HTTP Request `HEAD /uploads/images/<cover>` | statut HTTP du fichier de couverture (Q02) |
| `Appliquer les règles` | Code (JavaScript) | règles Q01 à Q09 ; lève une erreur si le catalogue est vide ou invalide |
| `If` | If | décision : au moins un constat, rapport complet. Aucun constat, mail court |
| `Construire le rapport` | Code (JavaScript) | sujet, HTML échappé, CSV protégé contre les formules |
| `Joindre le CSV` | Convert to File | fichier `constats-AAAA-MM-JJ.csv` (UTF-8 avec BOM) |
| `Mailpit Local` | Send Email | rapport au responsable |
| `Send an Email` | Send Email | mail « Aucun constat » à `tech@library.test` |
| `Error Trigger` → `Send an Email` | workflow `Audit qualité - alerte` | mail à `tech@library.test` quand une exécution automatique échoue |

## 10. Diagnostic

| Symptôme | Cause | Solution |
| --- | --- | --- |
| « Your n8n server is configured to use a secure cookie » | éditeur ouvert en HTTP depuis Safari ou par une IP | ouvrir http://localhost:5678 dans Chrome ou Firefox ; en dernier recours, `-e N8N_SECURE_COOKIE=false` (local uniquement) |
| « SAVEPOINT … does not exist » | jeu de test chargé sans `--append` | supprimer la base, la recréer, la migrer, puis charger avec `--append` |
| « EPROTO … wrong version number » | `apiUrl` en https, API en HTTP | aligner `apiUrl` sur le tableau de l'étape 3 |
| « Credentials not found » | credentials vides après l'import | choisir le credential dans chaque node |
| `ECONNREFUSED` sur `Se connecter` | Symfony arrêté, ou `apiUrl` en `localhost` | relancer Symfony ; dans Docker, utiliser `host.docker.internal` |
| erreur de certificat | certificat local de `symfony serve` inconnu de n8n | option *Ignore SSL Issues* (déjà active, local uniquement) |
| 401 « Invalid credentials. » | mauvais mot de passe dans le credential | reprendre celui de `UserFactory` ; recharger les fixtures si besoin |
| 401 « JWT Token not found » | en-tête `Authorization` absent | vérifier `Bearer {{ $json.token }}` dans `Lire le catalogue` |
| `Appliquer les règles` : « Catalogue vide ou invalide » | API vide ou réponse inattendue | recharger le jeu de test (étape 2) |
| pas de mail | Mailpit arrêté | `docker compose up -d mailer` |
| le workflow d'alerte ne part pas | exécution manuelle, ou alerte non publiée | tester par une exécution planifiée ; publier l'alerte |

Pour chercher la cause d'un échec : onglet *Executions* du workflow (entrée et sortie de chaque node), puis `docker logs n8n`, puis `var/log/dev.log` côté Symfony.
