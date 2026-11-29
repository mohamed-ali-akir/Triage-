# Fonctionnalités et avancement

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

Le tri par IA, les réponses suggérées et l'évaluation ont leur propre document : [IA.md](IA.md).

## Centre d'aide, pièces jointes et satisfaction

Ces fonctions viennent de la comparaison avec les helpdesks du marché
([FEUILLE_DE_ROUTE.md](FEUILLE_DE_ROUTE.md)).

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

![Articles suggérés pendant la saisie d'un ticket](captures/centre-aide-suggestions.png)

## Tableau de bord

L'administrateur dispose d'un tableau de bord : tickets par statut et par catégorie, délais
moyens, tickets en retard par rapport aux délais cibles (`config/tickets.php`), satisfaction
des demandeurs, décisions des techniciens sur les suggestions de l'IA, consommation de l'IA par
jour. Les délais et les retards sont recalculés toutes les cinq minutes. Le bouton « Exporter
les tickets (CSV) » produit un fichier lisible par un tableur, sans les descriptions ni les
messages.

![Tableau de bord](captures/tableau-de-bord.png)

## Application mobile

Le dossier `mobile/` contient l'application Android du technicien (Kotlin, Jetpack Compose,
Retrofit) : connexion, tickets assignés, détail, changement de statut, réponse. Elle utilise
l'API REST décrite dans [API.md](API.md). Installation et lancement :
[mobile/README.md](../mobile/README.md).
