# Apprendre avec l'application iOS

Pour chaque jalon : les choix importants et ce qu'on a écarté, un exercice à coder toi-même
avec le test qui le valide, et deux questions qu'on pourrait te poser à l'oral.

Sans Mac, tu peux quand même compiler et tester le cœur (`ios/TriageKit`) : la chaîne Swift
existe pour Windows et pour Linux (swift.org). Dans `ios/TriageKit`, lance `swift test`. Les
écrans et le parcours sur simulateur, eux, ne tournent que sur la CI macOS.

## J1 — Socle et outillage

### Choix

- **Un package Swift pour le cœur, séparé de l'application.** Chaque couche est une cible du
  package. Un import à rebours ne compile pas, et le script `ios/scripts/check-architecture.swift`
  refuse un import transitif non déclaré, que le compilateur laissait passer (vérifié : l'option
  `--explicit-target-dependency-import-check` ne l'attrape pas avec Swift 6.4). Écarté : un seul
  module avec des dossiers, où rien n'empêche le domaine d'importer le réseau.
- **XcodeGen plutôt qu'un `.xcodeproj` commité.** Le projet Xcode est un gros fichier illisible,
  qui change à chaque clic dans Xcode. `project.yml` fait 80 lignes, se relit dans une pull
  request, et la CI régénère le projet. Écarté : Tuist, plus puissant mais plus lourd pour une
  seule application.
- **Deux jobs de CI.** Le cœur est testé sous Linux, dans l'image officielle `swift` : rapide et
  sans Mac. Seul ce qui demande Xcode (application, simulateur) tourne sur macOS.

### Exercice

Dans `ios/TriageKit/Tests/TriageDomainTests/ToolchainTests.swift`, ajoute un test qui vérifie
qu'une date de l'API sans fuseau (`2026-11-23T12:19:50`) est **refusée** par
`Date(_:strategy: .iso8601)`. Le test passe quand l'appel lève une erreur :
`#expect(throws: (any Error).self) { try Date("2026-11-23T12:19:50", strategy: .iso8601) }`.
Pourquoi c'est important : une date sans fuseau serait interprétée différemment selon le pays
du téléphone.

### Questions d'oral

1. Comment prouvez-vous que votre domaine ne dépend pas du réseau ou de l'interface ?
2. Vous n'avez pas de Mac : comment savez-vous que votre application iOS compile et fonctionne ?

## J2 — Domaine et cas d'utilisation

### Choix

- **Le serveur décide, l'application affiche.** `TicketStatus` n'est pas une énumération des
  statuts : c'est un code et un libellé, tels que le serveur les envoie. L'application ne sait
  pas quelle transition est permise ; elle propose ce que le serveur liste dans
  `allowedStatuses`. Écarté : recopier la machine à états de Laravel en Swift, avec le risque que
  les deux divergent.
- **Un seul endroit oublie la session morte.** `SessionKeeper` donne le jeton aux cas
  d'utilisation et efface la session dès qu'elle a expiré ou que le serveur répond 401. Aucun
  écran ne peut l'oublier. Écarté : traiter le 401 dans chaque écran.
- **Le jeton ne s'affiche jamais.** `AccessToken` et `Credentials` redéfinissent leur
  description : un `print` ou un journal montre « ••• ». Le test `tokenIsRedacted` le vérifie.
- **La déconnexion oublie d'abord, prévient ensuite.** `LogOut` efface la session de l'appareil
  avant d'appeler le serveur : même sans réseau, le téléphone ne garde rien.

### Exercice

Ajoute à `MessageRules` une règle : un message ne peut pas contenir uniquement des chiffres
(par exemple « 1234 »). Écris d'abord le test dans
`ios/TriageKit/Tests/TriageDomainTests/DomainTests.swift` :
`#expect(throws: TriageError.self) { try MessageRules.normalized("1234") }`, puis la règle
(un nouveau cas `ValidationIssue.messageOnlyDigits`). Demande-toi ensuite pourquoi il faudrait
aussi l'ajouter côté Laravel.

### Questions d'oral

1. Pourquoi l'application ne connaît-elle pas la machine à états des tickets ?
2. Que se passe-t-il si le jeton expire pendant que le technicien consulte un ticket ?
