# Triage

Helpdesk interne avec tri assisté par IA — projet de BTS SIO option SLAM.

Les salariés d'une PME déclarent leurs incidents informatiques. Une IA propose une catégorie,
une priorité et une réponse ; **un technicien valide toujours avant toute action**.

![File des tickets](docs/captures/file-des-tickets.png)

## Avancement

| Phase | Contenu | État |
|---|---|---|
| 1 | Socle : authentification, rôles, tickets, machine à états, fil de discussion, notifications, CI | Terminée |
| 2 | Tri par IA : classification, anonymisation, validation par le technicien, mode dégradé | Terminée |
| 3 | Base de connaissances, réponses suggérées avec sources, détection des doublons | Terminée |
| 4 | Évaluation de l'IA, modèle local, tableau de bord, délais cibles, purge RGPD | Terminée |
| 5a | API REST du technicien (Sanctum) | Terminée |
| 5b | Application Android du technicien (dossier `mobile/`) | Terminée, testée sur émulateur par la CI |
| 6 | Sécurité : audit et 16 correctifs | Terminée |
| 7 | Pour les entreprises : centre d'aide, pièces jointes, satisfaction, affectation, export | Terminée |

## Documentation

- [Cahier des charges](docs/CAHIER_DES_CHARGES.md)
- [Modèle de données et diagrammes](docs/MODELE_DONNEES.md)
- [Journal des décisions techniques](docs/DECISIONS.md)
- [Protection des données personnelles (RGPD)](docs/RGPD.md)
- [Sécurité : audit, corrections et limites](docs/SECURITE.md)
- [Feuille de route : Triage face aux helpdesks du marché](docs/FEUILLE_DE_ROUTE.md)
- [API REST de l'application mobile](docs/API.md)
- [Application Android du technicien](mobile/README.md)
- [Évaluations du tri par IA](docs/evaluations/README.md)

## Prérequis

- PHP 8.3 ou plus récent, avec les extensions `pdo_mysql` et `pdo_sqlite`
- Composer 2
- Node.js 20 ou plus récent
- MySQL 8 ou MariaDB 10.6 (ou SQLite pour un essai rapide)

## Installation pas à pas

```bash
git clone https://github.com/mohamed-ali-akir/Triage-.git triage
cd triage

# 1. Dépendances PHP et JavaScript
composer install
npm install

# 2. Configuration
cp .env.example .env
php artisan key:generate
```

Créez ensuite la base de données, puis renseignez son accès dans `.env` :

```sql
CREATE DATABASE triage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
# 3. Tables et données de démonstration
php artisan migrate --seed

# 4. Compilation des feuilles de style
npm run build

# 5. Lancement
php artisan serve
```

L'application est disponible sur <http://localhost:8000>.

Pour repartir d'une base propre à tout moment (avant une démonstration par exemple) :

```bash
php artisan migrate:fresh --seed
```

### Essai rapide avec SQLite

Sans MySQL, remplacez dans `.env` le bloc `DB_*` par la seule ligne `DB_CONNECTION=sqlite`,
créez le fichier vide `database/database.sqlite`, puis reprenez à l'étape 3.

## Comptes de démonstration

Tous les comptes ont le mot de passe `password`. **Ils ne doivent jamais exister en production** :
le seeder de démonstration ne s'exécute pas quand `APP_ENV=production`.

| Rôle | Nom | Adresse e-mail |
|---|---|---|
| Administrateur | Alice Martin | `admin@triage.test` |
| Technicien | Thomas Bernard | `tech1@triage.test` |
| Technicien | Sarah Petit | `tech2@triage.test` |
| Utilisateur | Julie Moreau | `julie.moreau@triage.test` |
| Utilisateur | Karim Benali | `karim.benali@triage.test` |
| Utilisateur | Sophie Lambert | `sophie.lambert@triage.test` |
| Utilisateur | Marc Dubois | `marc.dubois@triage.test` |
| Utilisateur | Élodie Garnier | `elodie.garnier@triage.test` |

Le seeder crée aussi 15 tickets, dans tous les statuts, avec leurs messages et leur historique.

## Variables `.env` importantes

| Variable | Rôle | Valeur par défaut |
|---|---|---|
| `APP_URL` | Adresse de l'application (utilisée dans les e-mails) | `http://localhost:8000` |
| `APP_LOCALE` | Langue de l'interface | `fr` |
| `APP_TIMEZONE` | Fuseau horaire | `Europe/Paris` |
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Accès à la base de données | MySQL local, base `triage` |
| `QUEUE_CONNECTION` | File d'attente | `database` |
| `MAIL_MAILER` | Envoi des e-mails. `log` les écrit dans `storage/logs/laravel.log` | `log` |
| `MAIL_FROM_ADDRESS` | Expéditeur des e-mails | `support@triage.test` |

## Tri par IA

L'IA est **désactivée par défaut** : l'application fonctionne sans elle, en tri manuel. Pour
l'activer, renseignez dans `.env` :

```dotenv
AI_ENABLED=true
AI_PROVIDER=anthropic
ANTHROPIC_API_KEY=votre-clé
```

| Variable | Rôle | Valeur par défaut |
|---|---|---|
| `AI_ENABLED` | Active le tri par IA | `false` |
| `AI_PROVIDER` | Fournisseur : `anthropic`. La valeur `fake` est réservée aux tests | `anthropic` |
| `ANTHROPIC_API_KEY` | Clé de l'API Claude. Ne la commitez jamais | vide |
| `ANTHROPIC_MODEL` | Modèle Claude utilisé | `claude-opus-5-5` |
| `ANTHROPIC_EFFORT` | Profondeur de raisonnement (`low`, `medium`, `high`) | `low` |
| `ANTHROPIC_REFUSAL_FALLBACK` | Si le modèle refuse une requête, l'API la rejoue sur le modèle de repli qu'elle recommande. Sans effet avec un modèle Haiku, qui n'a pas de repli | `true` |
| `AI_TIMEOUT` | Délai maximal d'une réponse, en secondes | `30` |
| `AI_RATE_LIMIT_PER_MINUTE` | Nombre maximal d'appels à l'IA par minute | `20` |
| `AI_LOW_CONFIDENCE_THRESHOLD` | Seuil du badge « Confiance faible » | `0.7` |

Pour vérifier la clé, le modèle et la connexion en un seul appel :

```bash
php artisan triage:ai-check
```

La commande envoie un ticket d'essai et affiche le classement obtenu, la durée et le coût, ou
bien la cause de l'échec et la variable à corriger.

Ce qui est garanti, IA activée ou non :

- Les données personnelles (e-mails, téléphones, noms, adresses IP, mots de passe) sont
  remplacées par des jetons **avant** l'envoi.
- L'IA ne modifie jamais un ticket : elle propose, un technicien accepte, corrige ou rejette.
- Si l'IA est en panne ou trop lente, le ticket part en tri manuel et rien n'est bloqué.
- Le journal `ai_logs` ne contient que des chiffres (jetons, durée, coût), jamais de texte.

Les données de démonstration contiennent des suggestions dans tous les états (en attente,
acceptée, modifiée, rejetée) sans qu'aucun appel à une IA soit nécessaire.

![Suggestion de l'IA](docs/captures/suggestion-ia.png)

### Réponses suggérées et doublons

Quand un article publié de la base de connaissances correspond au ticket, l'IA rédige un
brouillon de réponse et **cite les articles utilisés**. Si aucun article ne convient, elle le dit
au lieu d'inventer. Le technicien relit le brouillon, le corrige et l'envoie lui-même.

L'application signale aussi les tickets ouverts qui semblent porter sur le même problème
(par exemple deux signalements de la même imprimante).

![Réponse suggérée](docs/captures/reponse-suggeree.png)

## Évaluer l'IA

La commande `triage:evaluate` fait classer 60 tickets étiquetés à la main par l'IA et par une
méthode de référence par mots-clés, puis écrit un rapport dans `docs/evaluations/`.

```bash
php artisan triage:evaluate --baseline-only                     # la référence seule, sans IA
php artisan triage:evaluate                                     # l'IA configurée dans .env
php artisan triage:evaluate --model=claude-opus-5-5 --model=claude-haiku-5-5
php artisan triage:evaluate --provider=ollama --model=llama3.2  # un modèle local
```

Le rapport donne la précision avec sa marge d'erreur, la précision par catégorie, une matrice
de confusion, le temps moyen, le coût estimé et la fiabilité du score de confiance. Détails et
limites : [docs/evaluations/README.md](docs/evaluations/README.md).

Premier résultat réel, avec deux petits modèles locaux : 60 % et 62 % sur la catégorie, contre
78 % pour la référence par mots-clés. Après la relecture des 60 étiquettes par l'étudiant (trois
corrections), ces chiffres deviennent 63 %, 62 % et 82 % : la conclusion ne change pas. L'évaluation avec Claude n'a pas été faite, faute de clé
d'API : c'est une limite assumée du projet, décrite dans le même document.

### Modèle local avec Ollama

Avec `AI_PROVIDER=ollama`, le modèle tourne sur votre machine : aucune donnée ne sort et un
appel ne coûte rien. Installez [Ollama](https://ollama.com), téléchargez un modèle
(`ollama pull llama3.2`), puis réglez `OLLAMA_MODEL` dans `.env`.

## Centre d'aide, pièces jointes et satisfaction

Ces fonctions viennent de la comparaison avec les helpdesks du marché
([docs/FEUILLE_DE_ROUTE.md](docs/FEUILLE_DE_ROUTE.md)).

- **Centre d'aide.** Un administrateur ouvre un article à tous les salariés. Ils le lisent dans
  le centre d'aide, et il leur est suggéré pendant qu'ils saisissent le titre d'un ticket. Un
  article reste interne tant que personne n'en décide autrement.
- **Pièces jointes.** Captures d'écran, PDF et fichiers texte (3 fichiers de 5 Mo au plus par
  envoi), à la création du ticket ou ensuite. Les fichiers sont stockés hors du dossier public.
- **Satisfaction.** Quand son ticket est résolu, le demandeur donne une note de 1 à 5 et un
  commentaire facultatif.
- **Affectation.** Un administrateur ou un technicien donne un ticket trié à un collègue.
- **Clôture automatique.** Un ticket résolu depuis 7 jours sans réaction est clos
  (`TICKET_AUTO_CLOSE_DAYS`).

![Articles suggérés pendant la saisie d'un ticket](docs/captures/centre-aide-suggestions.png)

## Tableau de bord

L'administrateur dispose d'un tableau de bord : tickets par statut et par catégorie, délais
moyens, tickets en retard par rapport aux délais cibles (`config/tickets.php`), satisfaction
des demandeurs, décisions des techniciens sur les suggestions de l'IA, consommation de l'IA par
jour. Le bouton « Exporter les tickets (CSV) » produit un fichier lisible par un tableur, sans
les descriptions ni les messages.

![Tableau de bord](docs/captures/tableau-de-bord.png)

## Application mobile

Le dossier `mobile/` contient l'application Android du technicien (Kotlin, Jetpack Compose,
Retrofit) : connexion, tickets assignés, détail, changement de statut, réponse. Elle utilise
l'API REST décrite dans [docs/API.md](docs/API.md). Installation et lancement :
[mobile/README.md](mobile/README.md).

## Données personnelles

```bash
php artisan triage:purge-old-tickets --dry-run        # tickets clos ou résolus depuis plus de 24 mois
php artisan triage:anonymize-user adresse@exemple.fr  # droit à l'effacement
```

La purge est planifiée chaque nuit. Tout est décrit dans [docs/RGPD.md](docs/RGPD.md).

## Sécurité et mise en production

```bash
php artisan triage:check-deployment   # échoue tant que la configuration n'est pas sûre
```

La commande vérifie le mode débogage, HTTPS, le cookie de session, le compte de la base de
données, les comptes de démonstration, la double authentification du support et l'envoi réel
des e-mails. L'audit de
sécurité, les corrections et les limites connues sont dans [docs/SECURITE.md](docs/SECURITE.md).

| Variable | Rôle | Valeur par défaut |
|---|---|---|
| `REQUIRE_2FA_FOR_STAFF` | Impose la double authentification aux techniciens et aux administrateurs | `false` |
| `TRUSTED_PROXIES` | Adresse du proxy placé devant l'application, pour lire la vraie adresse du visiteur | vide |
| `LIMIT_TICKETS_PER_HOUR` | Tickets qu'un compte peut créer par heure | `20` |
| `LIMIT_MESSAGES_PER_MINUTE` | Messages qu'un compte peut envoyer par minute | `10` |
| `LIMIT_API_REQUESTS_PER_MINUTE` | Appels de l'API mobile par minute et par compte | `120` |
| `OLLAMA_ALLOW_INSECURE` | Accepte Ollama en HTTP sur une autre machine | `false` |

Un compte créé par un administrateur reçoit un mot de passe provisoire : il doit le remplacer à
sa première connexion. Le journal de sécurité est écrit dans `storage/logs/audit-*.log`.

## File d'attente

Les notifications (et, à partir de la phase 2, les appels à l'IA) passent par une file
d'attente stockée en base de données. Il faut donc un processus qui la traite :

```bash
php artisan queue:work
```

Sans ce processus, l'application fonctionne mais les notifications restent en attente.

Le planificateur de Laravel lance quatre tâches : il envoie en tri manuel les tickets que l'IA
n'a pas traités à temps (par exemple si le worker est arrêté), il clôt les tickets résolus
depuis plusieurs jours, il supprime les jetons mobiles expirés et il purge chaque nuit les
tickets trop anciens. En production, une seule ligne de cron suffit ; en développement,
lancez-le à la main :

```bash
php artisan schedule:work
```

En développement, `composer dev` lance en une commande le serveur, la file d'attente et Vite.

## Qualité

```bash
php artisan test     # tests (Pest)
composer analyse     # analyse statique (PHPStan niveau 6)
composer lint        # style du code (Pint)
composer quality     # les trois à la suite
```

La CI GitHub Actions exécute les mêmes contrôles à chaque pull request : tests sur SQLite
(PHP 8.3 et 8.4) et sur MySQL, PHPStan, Pint, `composer audit`, compilation des assets, tests et
compilation de l'application mobile.

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Enums` | Rôles, statuts, priorités. La machine à états est dans `TicketStatus` |
| `app/Services/Tickets` | `TicketWorkflow` (seul point d'entrée pour modifier un ticket) et `TicketNotifier` |
| `app/Services/Ai` | `AiProvider` et ses fournisseurs, `TicketClassifier`, `SuggestionReviewer`, journal des appels |
| `app/Services/Privacy` | `PiiMasker` (anonymisation avant envoi à l'IA) et `TicketAnonymizer` (purge RGPD) |
| `app/Services/Evaluation` | Jeu de test, méthode de référence, calcul des mesures, rapport |
| `app/Services/Dashboard` | Statistiques du tableau de bord |
| `app/Services/Kb` | Recherche dans la base de connaissances (plein texte MySQL, repli par mots-clés) |
| `app/Jobs` | Les trois traitements en file d'attente : classification, réponse suggérée, doublons |
| `resources/prompts` | Les prompts envoyés à l'IA |
| `app/Actions` | Opérations partagées entre le web et la future API (créer un ticket, publier un message) |
| `app/Policies` | Règles d'accès à un ticket |
| `app/Livewire` | File du technicien et fil de discussion |
| `app/Http` | Contrôleurs, Form Requests, middleware |
| `database/seeders` | Données de référence et données de démonstration |
| `tests` | Tests de fonctionnalité (`Feature`) et unitaires (`Unit`) |
