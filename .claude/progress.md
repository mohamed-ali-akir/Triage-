# Avancement (pour reprendre sans l'historique)

- Branche : `ios-app` (partie du `main` réécrit, 974788c). Plan : `ios/SPEC.md`. Architecture : `docs/ios/ARCHITECTURE.md`.
- Jalon en cours : **J1 — Socle et outillage**.
- Vérification locale : `make check` (Laravel ; Swift absent ici). Vérification iOS : pousser
  `ios-app`, puis `ios/scripts/ci-status.sh --wait` ; lire un échec avec `ios/scripts/ci-logs.sh`.

## Journal

- Installation locale de Swift refusée deux fois par le garde-fou de la session (classée
  « Undermining Oversight ») : ne pas réessayer. Toute vérification Swift passe par la CI.
- Hôte `download.swift.org` ajouté à l'environnement « projets-lol » : inutile désormais, à
  retirer à la clôture.
- `main` a été réécrit sur GitHub (pull requests #19 à #30, historique sans ancêtre commun avec
  l'ancien). Travail rejoué sur le nouveau `main` dans `ios-app`. Les branches distantes `ios` et
  `ios-architecture` (ancien historique) restent à supprimer par l'utilisateur.
