---
paths:
  - "ios/**"
  - "contracts/**"
---

# Application iOS

- Couches du package `ios/TriageKit` : `TriageDomain` ← `TriageApplication` ← `TriageHTTP` et
  `TriagePresentation` ← application `ios/TriageApp`. Une cible n'importe que ce qu'elle déclare
  dans `Package.swift` : n'ajoute jamais de dépendance à rebours.
- `TriageDomain`, `TriageApplication`, `TriagePresentation` et `TriageHTTP` n'importent aucun
  framework Apple (ni SwiftUI, ni UIKit, ni Security) : Foundation et Observation seulement. Ils
  doivent compiler sous Linux.
- Le serveur est l'autorité : les statuts proposés viennent de `allowed_statuses`. Ne recode
  jamais la machine à états des tickets dans l'application.
- ViewModels : `@MainActor @Observable`, un état immuable par écran. Aucune phrase d'interface en
  dur dans le package : il expose des cas que la vue traduit avec le catalogue de chaînes.
- Le jeton ne passe que par le port `CredentialStore`. Jamais dans un journal, `UserDefaults`,
  une erreur ou un message.
- Tests du package : Swift Testing (`import Testing`, `@Test`, `#expect`). XCUITest seulement
  pour les parcours de bout en bout.
- Aucune dépendance tierce dans `Package.swift` ni dans `project.yml`.
- Style swift-format (`ios/.swift-format`) : `case` aligné sur `switch`, `case .foo(let a)`
  plutôt que `case let .foo(a)`, pas de `forEach`, pas de plusieurs fermetures finales, virgule
  finale dans les littéraux sur plusieurs lignes, `@Test("…", arguments: […])` sur plusieurs
  lignes avec un argument par ligne. Si la CI échoue sur le style, `ios/scripts/apply-ci-format.sh`
  applique le diff qu'elle affiche.
- Les fichiers de `contracts/api-v1/` sont produits par le test Laravel `ApiContractTest` : ne
  les modifie pas à la main.
