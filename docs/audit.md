# Auto-audit du workflow « Audit qualité du catalogue »

Seize constats sur les six axes de la consigne : 1 de criticité haute, 4 moyenne, 8 faible et 3 conformes. La procédure a été corrigée puis validée par la reproduction sur un second poste. Les autres points restent ouverts et sont justifiés : la preuve de concept tourne en local, avec des données fictives. Ils deviennent des conditions avant une mise en production.

**Méthode.** Relecture de l'export JSON, de la configuration de l'instance n8n et de l'API ; tests de [`plan-de-test.md`](plan-de-test.md) ; `composer audit`. Audit réalisé les 21 et 22/12/2026 sur l'instance locale n8n 3.6.8.

**Criticité** = gravité de l'impact × probabilité dans le contexte réel du projet (poste local, données de test, réseau de l'école) :

- **Haute** : exploitable ou bloquant dans ce contexte ;
- **Moyenne** : à traiter avant une mise en production ;
- **Faible** : impact limité ou improbable ;
- **Conforme** : point vérifié sans écart.

## Constats

| Réf. | Axe | Constat | Preuve | Risque | Criticité | Préconisation | État |
| --- | --- | --- | --- | --- | --- | --- | --- |
| AUD-01 | Sécurité | Cookie de session n8n sans attribut *Secure* (`N8N_SECURE_COOKIE=false`), éditeur publié sur toutes les interfaces (`-p 5678:5678`) | [`n8n-config.txt`](preuves/n8n-config.txt) | session de l'éditeur interceptable en clair depuis le réseau de l'école | Moyenne : l'éditeur est joignable depuis le réseau, mais il faut un attaquant sur ce réseau | publier sur `127.0.0.1:5678` et ouvrir l'éditeur par `localhost` (contexte sécurisé), retirer la variable ; sur un serveur, HTTPS | Ouvert, justifié : poste local, données de test |
| AUD-02 | Sécurité | Vérification TLS désactivée (*Ignore SSL Issues*) sur 3 nodes HTTP | [`n8n-config.txt`](preuves/n8n-config.txt) | interception du mot de passe du compte n8n et du jeton (attaque de l'homme du milieu) | Faible en local (trafic interne au poste) ; Haute si gardée en production | certificat reconnu sur l'instance cible, ou autorité locale déclarée à n8n (`NODE_EXTRA_CA_CERTS`), puis désactiver l'option | Ouvert, justifié en local |
| AUD-03 | Sécurité | SMTP sans chiffrement ni authentification (Mailpit) | [`n8n/README.md`](../n8n/README.md) §5 | rapport lisible sur le réseau | Faible : serveur de test, aucun mail ne sort du poste | SMTP de l'école avec STARTTLS et compte dédié | Ouvert, justifié en local |
| AUD-04 | Sécurité, données | L'historique garde 14 jours la sortie de chaque node, dont le jeton JWT et le catalogue complet | [`n8n-config.txt`](preuves/n8n-config.txt) (pas de variable `EXECUTIONS_*`), T-API-01 (jeton de 3 600 s), capture de l'exécution | toute personne ayant accès à l'instance lit le jeton | Faible : jeton expiré au bout d'1 h, lecture seule, catalogue sans donnée personnelle ; le masquage (*Redact*) est payant en édition Community | sur une instance partagée, ne pas conserver les exécutions réussies (`EXECUTIONS_DATA_SAVE_ON_SUCCESS=none`) et réduire `EXECUTIONS_DATA_MAX_AGE` | Ouvert, justifié |
| AUD-05 | Sécurité | Compte technique au moindre privilège | T-API-01 et T-API-05 dans [`api-tests.txt`](preuves/api-tests.txt) | - | Conforme : `ROLE_USER`, écriture refusée (403) | - | Conforme |
| AUD-06 | Sécurité | Aucun secret dans les exports | [`n8n-config.txt`](preuves/n8n-config.txt) : aucune occurrence de mot de passe ni de jeton, aucune donnée épinglée | - | Conforme : credentials chiffrés dans n8n, référencés par leur nom | contrôler chaque nouvel export (`grep -c eyJ n8n/*.json` répond 0) | Conforme |
| AUD-07 | Fiabilité | Le rapport et l'alerte passent par le même serveur SMTP | conception | panne SMTP silencieuse : ni rapport ni alerte, seule trace dans l'historique | Moyenne : le responsable croit que tout va bien | second canal pour l'alerte (webhook d'une messagerie d'équipe) ou supervision de n8n | Ouvert, justifié : l'historique de n8n garde la trace de l'échec |
| AUD-08 | Sécurité | L'API renvoie la trace de pile avec les chemins des fichiers (`APP_ENV=dev`) | T-API-05 dans [`api-tests.txt`](preuves/api-tests.txt) | divulgation de la structure du serveur | Faible ici (poste de développement) ; Moyenne si l'API est ouverte au réseau en `dev` | `APP_ENV=prod` sur toute instance joignable depuis le réseau | Ouvert, justifié en développement |
| AUD-09 | Sécurité | 93 alertes de sécurité dans les dépendances, dont 24 de gravité haute (`symfony/serializer`, `http-foundation`, `security-http`, `easyadmin-bundle`…) | [`composer-audit.txt`](preuves/composer-audit.txt) | failles connues dans l'API dont dépend le workflow | Haute : correctifs publiés, exploitables sur l'API exposée | `composer update` avant toute mise en ligne, puis tests PHPUnit et T-N8N-01 | Ouvert, justifié : API locale, données fictives, tous les tests seraient à rejouer |
| AUD-10 | Performance, Green IT | `/api/books` renvoie tout le catalogue sans pagination, et 36 requêtes HEAD partent à chaque exécution | T-API-04 (11,8 ko en 0,08 s), `src/Entity/Book.php` (`shortcut:`) | coût qui grandit avec le catalogue | Faible : 1 exécution par semaine, 38 requêtes, quelques kilo-octets | pagination au-delà d'environ 1 000 livres ; fréquence hebdomadaire à conserver | Ouvert, justifié par le volume |
| AUD-11 | Fiabilité | Une exécution manquée n'est pas rattrapée : *If Execution Is Missed* vaut par défaut *Don't Run Missed Executions* (`skip`) | catalogue des nodes de l'instance 3.6.8 ; export sans `misfirePolicy`, donc valeur par défaut | si n8n est arrêté le lundi à 8 h, aucun rapport cette semaine-là, sans alerte | Faible : rapport hebdomadaire, perte d'une semaine au pire | *Run the Most Recent Missed Execution* : une seule exécution de rattrapage, donc pas de doublon | Ouvert, justifié : une semaine de rapport perdue au pire |
| AUD-12 | Maintenabilité | Noms par défaut dans l'export (`Mailpit Local`, `Send an Email`, `Custom Auth account`, `SMTP account`) | [`audit-qualite.json`](../n8n/audit-qualite.json) | workflow difficile à relire et à reprendre | Faible | procédure alignée sur les noms de l'export ([`n8n/README.md`](../n8n/README.md) §5 et §9) | Traité |
| AUD-13 | Pertinence, consigne | Le premier export n'avait pas de node `If` : le choix entre « aucun constat » et rapport complet se faisait dans le code de `Construire le rapport` | premier export, du 21/12, remplacé le 22/12 | décision invisible sur le schéma du workflow | Moyenne : décision demandée par la consigne, difficile à voir sans lire le code | export refait depuis n8n, avec un node `If` après `Appliquer les règles` | Corrigé, vérifié par T-N8N-08 dans [`banc-decision.txt`](preuves/banc-decision.txt) |
| AUD-14 | Maintenabilité | Les règles sont en JavaScript dans un node Code, sans test automatisé dans le dépôt | export ; banc Node.js hors dépôt | régression invisible lors d'une modification | Moyenne si les règles évoluent | versionner le code des nodes et un test sur le jeu de test ; si l'audit devient permanent, porter les règles dans Symfony avec PHPUnit | Ouvert, justifié : réglé par l'option B du dossier (règles dans Symfony) |
| AUD-15 | Portabilité | `host.docker.internal` ne vaut que pour Docker Desktop ; credentials et workflow d'erreur à reconfigurer après import | [`n8n/README.md`](../n8n/README.md) §3 à §7 | import qui échoue sans procédure | Faible : URL centralisée dans `Config`, étapes documentées | procédure de reproduction | Traité |
| AUD-16 | Pertinence | n8n pour un contrôle en lecture seule, hebdomadaire, sans écriture | conception | - | Conforme pour une preuve de concept ; voir l'analyse critique du dossier | si l'audit devient permanent : commande Symfony planifiée (Scheduler), testée par PHPUnit | Conforme |

## Corrections et nouveaux tests

| Point | Correction | Nouveau test | Résultat |
| --- | --- | --- | --- |
| ANO-01, ANO-02 | nom de la pièce jointe en mode *Expression*, champs *From* et *To* remplis | T-N8N-02 | conforme |
| Procédure | 8 blocages ou écarts relevés sur un second poste, repris dans la procédure | reproduction sur un second poste, puis par script sur un clone neuf | conforme : 36 livres, 16 signalés, 19 constats |
| AUD-12, AUD-15, ANO-04 | la procédure reprend les noms réels des nodes et des credentials | relecture de la procédure et des deux exports | conforme |
| AUD-13, R-03, ANO-04 | export refait depuis n8n, avec le node `If` et le mail « Aucun constat » | T-N8N-08, les deux branches | conforme |

## Relecture et reproduction

Un assistant IA (Claude) a rejoué la procédure par script sur un clone neuf le 22/12/2026, avec le résultat attendu : 36 livres, 16 signalés, 19 constats ([`preuves-reproduction.txt`](preuves/preuves-reproduction.txt)). Il a ensuite relu les deux exports. Ses constats R-01 à R-09 ont été contrôlés dans les exports et le dépôt : quatre sont corrigés ou traités, cinq restent ouverts.

| Réf. | Étape ou node | Constat | Criticité | Notre analyse et correction | État |
| --- | --- | --- | --- | --- | --- |
| R-01 | Étape 3, import | le 22/12, le dossier `n8n/` était absent du dépôt GitHub : la procédure s'arrêtait à l'import | Haute, bloquant | les deux exports sont publiés dans [`n8n/`](../n8n/) | Corrigé |
| R-02 | `Vérifier la couverture`, `Se connecter` | pas de relance : une seule image qui coupe la connexion arrête l'audit, sans rapport | Moyenne | nouveau : l'alerte part quand même, *Retry On Fail* réduirait le risque | Ouvert |
| R-03 | `If`, `Send an Email` | le node If et le mail court étaient décrits dans la procédure, mais absents de l'export | Moyenne | export refait avec les deux nodes, branches testées (AUD-13, T-N8N-08) | Corrigé |
| R-04 | `Config`, nodes de mail | noms différents de la procédure, `apiUrl` en https alors que le mode conseillé est http | Faible | noms réels repris dans la procédure, `apiUrl` réglé à l'étape `Config` | Corrigé |
| R-05 | 3 nodes HTTP Request | *Ignore SSL Issues* activé partout : hors du poste, mot de passe et jeton interceptables | Faible en local, haute sur l'instance de l'école | confirme AUD-02 | Ouvert |
| R-06 | `Appliquer les règles` | seul le code 404 est traité : une image en erreur 500 passe pour correcte | Faible | confirme ANO-03 : ajouter « couverture non vérifiée » au rapport | Ouvert |
| R-07 | `Schedule Trigger` | ni fuseau horaire ni rattrapage dans l'export : l'heure dépend du conteneur | Faible | confirme AUD-11 : le conteneur est lancé en `Europe/Paris` | Ouvert |
| R-08 | `Vérifier la couverture` | 36 requêtes envoyées, 30 suffisent : 4 livres sans couverture et 2 doublons | Faible | précise AUD-10 : gain de 6 requêtes par semaine, sans urgence | Ouvert |
| R-09 | Credentials | juste après l'import, l'exécution échoue : les credentials de l'export n'existent pas | Faible | confirme AUD-15 : la procédure les recrée | Traité |
