# Triage

Helpdesk interne avec tri assisté par IA (projet de BTS SIO SLAM) : application web Laravel,
API REST pour le technicien, application Android (`mobile/`), application iOS (`ios/`).

## Commandes

| Besoin | Commande |
|---|---|
| Installer (Laravel) | `composer setup` |
| Lancer le site, la file et Vite | `composer dev` |
| Données de démonstration | `php artisan migrate:fresh --seed` (comptes `*@triage.test`, mot de passe `password`) |
| **Tout vérifier avant un commit** | `make check` |
| Laravel seul | `make check-php` (Pint, PHPStan niveau 6, Pest) |
| Cœur iOS seul | `make check-ios` (sans Swift local, il affiche que la CI s'en charge) |
| État de la CI du commit courant | `ios/scripts/ci-status.sh --wait` |
| Fin du journal d'un job de CI | `ios/scripts/ci-logs.sh "iOS — cœur"` |
| Appliquer la mise en forme Swift demandée par la CI | `ios/scripts/apply-ci-format.sh` |
| Android, client de l'API | `cd mobile && ./gradlew :core:test` |
| Projet Xcode (Mac seulement) | `cd ios && xcodegen generate` |

## Conventions

- Code et commentaires en anglais ; interface et documentation en français.
- Commits en français, préfixés : `feat:`, `fix:`, `test:`, `docs:`, `ci:`, `refactor:`.
- Chaque choix technique va dans `docs/DECISIONS.md`, en 3 à 5 lignes.
- Une branche et une pull request par phase ; jamais de poussée sur `main`, jamais de fusion
  sans l'utilisateur.
- Commentaires seulement quand la logique n'est pas évidente.
- Laravel : actions dans `app/Actions`, règles d'accès dans les Policies, machine à états dans
  `TicketStatus` et `TicketWorkflow`. Les erreurs métier sont des `TicketWorkflowException`.
- Projet iOS : plan et avancement dans `ios/SPEC.md`, règles Swift dans `.claude/rules/ios.md`.

## Pièges

- **Aucun test n'appelle une vraie API** : `Http::preventStrayRequests()` est actif, l'IA est
  désactivée (`AI_ENABLED=false`) et le fournisseur est `fake` dans `phpunit.xml`.
- Les tests Feature lient `KbSearch` à la recherche par mots-clés (`tests/Pest.php`) : la
  recherche plein texte MySQL ne voit pas les lignes d'une transaction de test. Les tests MySQL
  réels sont dans `tests/Integration`.
- Le test de contrat de l'API (`contracts/api-v1/`) ne tourne que sur SQLite : sur MySQL les
  identifiants ne reviennent pas en arrière avec la transaction. Régénérer :
  `UPDATE_CONTRACTS=1 php artisan test --filter=ApiContract`.
- Un mot de passe écrit dans un ticket est remplacé par « [mot de passe retiré] » à
  l'enregistrement : les tests qui en écrivent un doivent s'y attendre.
- **Pas de Swift ni de Mac ici** : le cœur iOS est vérifié par le job « iOS — cœur (Linux) »,
  l'application par « iOS — application (macOS) ». Pousser sur `ios-app`, puis
  `ios/scripts/ci-status.sh --wait` ; un échec se lit avec `ios/scripts/ci-logs.sh`.
- Un job macOS « cancelled » sans aucune étape n'a pas obtenu de runner : ce n'est pas un échec
  du code. Le relancer (`gh api -X POST repos/{owner}/{repo}/actions/runs/<id>/rerun-failed-jobs`)
  une fois le workflow terminé. De même pour une erreur 429 de Maven Central côté Android.
- `ios/Triage.xcodeproj` et `ios/TriageApp/Info.plist` sont générés par XcodeGen depuis
  `ios/project.yml` : ne jamais les modifier à la main ni les committer.
- La CI Laravel et Android ne tourne que sur une pull request (ou sur `main`).
- Dans une copie de travail (worktree), `vendor/` n'existe pas : le copier depuis le checkout
  principal (`cp -a <checkout>/vendor .`) ; ne pas le lier par un lien symbolique, l'autoload
  chargerait le code du checkout principal.
