# Chine Express Import

Extension Chrome de l'équipe : elle lit la fiche produit d'un fournisseur ouverte dans l'onglet et l'envoie dans les imports de la plateforme. Le produit n'entre dans le catalogue qu'après relecture dans l'administration.

| Site | Lecture |
|---|---|
| Alibaba, AliExpress, 1688 | Détaillée : prix par quantité ou par variante, variantes, caractéristiques, fournisseur |
| Autres sites | Simple : titre, photos et prix, si le site les publie pour Google ou les réseaux sociaux |

Les prix de 1688 sont en yuans (CNY) et les textes en chinois.

## Installer

1. Ouvrir `chrome://extensions` et activer « Mode développeur ».
2. Cliquer sur « Charger l'extension non empaquetée » et choisir ce dossier `extension/`.
3. Épingler « Chine Express Import » depuis l'icône en forme de puzzle.

Après une modification du code, cliquer sur la flèche de rechargement de l'extension.

## Utiliser

1. Être connecté à la plateforme dans le même Chrome, avec un compte autorisé à créer des produits.
2. Chercher un produit, par exemple depuis `/admin/trouver`, ouvrir sa fiche et attendre la fin du chargement.
3. Cliquer sur l'icône. La fenêtre montre le prix de vente proposé ; un encadré jaune indique ce qui n'a pas été trouvé.
4. Cliquer sur « Importer », puis sur « Relire et ajouter ».
5. S'il manque une information visible sur la page, cliquer sur « Copier le diagnostic » et le transmettre au développeur.
   Il contient le lien et les noms des champs de la page, pas leur contenu.

## Connexion à la plateforme

L'extension utilise la session déjà ouverte dans Chrome. Elle ne demande ni n'enregistre de mot de passe.

À la mise en ligne, remplacer `http://localhost:5173` par l'adresse du site dans `config.js` **et** dans `host_permissions` de `manifest.json`.

Si l'extension est empaquetée, garder `extension.pem` en lieu sûr : cette clé permet de publier en son nom. Elle est exclue de Git.

## Fichiers

| Fichier | Rôle |
|---|---|
| `manifest.json` | Nom, icônes, autorisations : l'onglet ouvert, au clic seulement, et la plateforme |
| `config.js` | Adresse de la plateforme |
| `plateforme.js` | Session, prix proposés et envoi du produit |
| `lecteurs/commun.js` | Outils partagés et lecture de secours |
| `lecteurs/alibaba.js`, `aliexpress.js`, `1688.js` | Un lecteur par site |
| `lecteurs/general.js` | Tous les autres sites |
| `fenetre.*` | Affiche le résultat et lance l'import |

Pour lire un autre site en détail : créer un fichier dans `lecteurs/` et l'inscrire dans `SITES` (`fenetre.js`), puis dans `frontend/src/features/products/marketplaces.ts` pour la recherche.
