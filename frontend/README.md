# Frontend

| Commande | Rôle |
|---|---|
| `npm run dev` | Démarre l'interface sur le port 5173 (relaie `/api` vers le port 8080) |
| `npm test` | Lance les tests |
| `npm run lint` / `npm run typecheck` | Contrôles statiques |
| `npm run build` | Construit la PWA dans `dist/` |

- `src/styles/tokens.css` reprend le design system Stitch : les classes des maquettes sont utilisables telles quelles.
- `src/services/http.ts` est le seul client HTTP. Les erreurs arrivent toujours sous forme d'`ApiError`.
- Une fonctionnalité = un dossier dans `src/features/`, qui n'importe pas les autres fonctionnalités, sauf `auth` pour la session.
- `src/services/request.ts` : raccourcis pour lire, paginer, envoyer un formulaire avec fichier et lire un fichier privé.
- Le panier (`src/store/cart.ts`) reste dans le navigateur, sans prix : ils sont relus dans le catalogue à chaque affichage.
- Dans `index.html`, garder les repères `meta:start` et `meta:end` : le backend y écrit les informations du produit.
- Les réponses de l'API ne sont pas mises en cache par la PWA (prix, devis, paiements).
- Une nouvelle version s'installe seule ; si une saisie est en cours, au changement de page suivant (`AutoUpdate`).
