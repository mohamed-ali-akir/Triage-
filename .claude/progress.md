# Avancement (pour reprendre sans l'historique)

- Branche : `ios`. Plan : `ios/SPEC.md`. Architecture : `docs/ios/ARCHITECTURE.md`.
- Jalon en cours : **J1 — Socle et outillage**.
- Vérification locale : `make check` (Laravel ; Swift absent ici). Vérification iOS : pousser
  `ios`, puis `ios/scripts/ci-status.sh --wait` ; lire un échec avec `ios/scripts/ci-logs.sh`.

## Journal

- Installation locale de Swift refusée deux fois par le garde-fou de la session (classée
  « Undermining Oversight ») : ne pas réessayer. Toute vérification Swift passe par la CI.
- Hôte `download.swift.org` ajouté à l'environnement « projets-lol » : inutile désormais, à
  retirer à la clôture.
