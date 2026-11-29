# Tri par IA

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
| `AI_PROVIDER` | Fournisseur : `anthropic` ou `ollama`. La valeur `fake` est réservée aux tests | `anthropic` |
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

![Suggestion de l'IA](captures/suggestion-ia.png)

## Réponses suggérées et doublons

Quand un article publié de la base de connaissances correspond au ticket, l'IA rédige un
brouillon de réponse et **cite les articles utilisés**. Si aucun article ne convient, elle le dit
au lieu d'inventer. Le technicien relit le brouillon, le corrige et l'envoie lui-même.

L'application signale aussi les tickets ouverts qui semblent porter sur le même problème
(par exemple deux signalements de la même imprimante).

![Réponse suggérée](captures/reponse-suggeree.png)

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
limites : [evaluations/README.md](evaluations/README.md).

Premier résultat réel, avec deux petits modèles locaux : 60 % et 62 % sur la catégorie, contre
78 % pour la référence par mots-clés. Après la relecture des 60 étiquettes par l'étudiant (trois
corrections), ces chiffres deviennent 63 %, 62 % et 82 % : la conclusion ne change pas.
L'évaluation avec Claude n'a pas été faite, faute de clé d'API : c'est une limite assumée du
projet, décrite dans le même document.

## Modèle local avec Ollama

Avec `AI_PROVIDER=ollama`, le modèle tourne sur votre machine : aucune donnée ne sort et un
appel ne coûte rien. Installez [Ollama](https://ollama.com), téléchargez un modèle
(`ollama pull llama3.2`), puis réglez `OLLAMA_MODEL` dans `.env`.
