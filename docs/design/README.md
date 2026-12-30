# Maquettes

Export du projet Stitch « Chine Express RDC Marketplace » (55 écrans le 28 décembre 2026, puis 106 fichiers le 29 décembre) dans [stitch/](stitch/).
Chaque fichier s'ouvre dans un navigateur. Ce sont des références visuelles : les données y sont fictives.

## Correspondance

| Écrans | Fonctionnalité | Lot |
|---|---|---|
| Accueil, aide, catalogue, détail produit, panier, grossistes, calculateur de fret | `storefront` | Fait |
| Tableau de bord client, offre de devis | `dashboard`, `quotations` | Fait |
| Suivi de commande, mes commandes, mes paiements | `orders`, `payments` (côté client) | Fait |
| Mon profil, mes messages, conversation, notifications | `auth`, `support`, `notifications` | Fait |
| PWA hors ligne, connexion, tableau de bord admin | `auth`, `dashboard` | Fait |
| Gestion produits | `products` | Fait |
| Checkout, gestion des devis | `quotations` | Fait |
| Vérification des paiements | `payments` | Fait |
| Partenaire Chine (tableau de bord, proposition, suivi d'achat) | `quotations`, `procurement` | Fait |
| Administration : fournisseurs, clients, utilisateurs et rôles, approvisionnement | `suppliers`, `customers`, `users`, `procurement` | Fait |
| Administration : expéditions, groupage | `logistics` | Fait |

## Écarts arbitrés

| Maquette | Décision |
|---|---|
| Couleurs marine et orange | Charte Stitch retenue |
| Police Manrope, titres de 24 à 44 px | Remplacés par Inter et l'échelle d'Alibaba (12, 14, 16, 20, 28 px), dans `frontend/src/styles/tokens.css` |
| « Total net à payer » transport compris | Transport affiché à part, hors du total |
| « Groupage » maritime et aérien | Proposé aux clients, lot 6 ([migration M9](../database/propositions-lot2/README.md)) |
| Prix dégressifs par quantité | Lot 3 ([migration M8](../database/propositions-lot2/README.md)) |
| Filtres du catalogue dans un encadré | Style Alibaba : colonne légère et étiquettes sur ordinateur, barre fixe et panneau du bas sur mobile |
| Photo de produit en tête de l'accueil | Remplacée par un mur de produits du catalogue en mouvement (`HomeHero.tsx`) |
| « Comment ça marche » en trois cartes | Remplacé par « De la Chine jusqu'à vous » : carte animée et cinq étapes (`ImportRoute.tsx`, données libres Natural Earth) |
| Favoris | Reportés, non affichés |
| Témoignages, compteurs d'articles, « fournisseur vérifié » | Non repris : données fictives ou fournisseur masqué |
| Tarifs du calculateur de fret | Paramètre `freight.rates`, modifiable par l'administration |
| « Demander une révision » du devis | Le devis est refusé et le motif ouvre une conversation ; un nouveau devis suit |
| Numéro de téléphone modifiable dans « Mon profil » | Affiché seulement : l'API ne permet pas de le changer |
| Nom d'adresse (« Dépôt Gombe »), nom des pièces jointes | Remplacés par le destinataire et « Pièce jointe » |
| Écrans d'administration | Même contenu, composants communs : menu marine à gauche, ou panneau sur mobile ; aucun chiffre fictif |
| En-tête réduit de l'espace client | En-tête de la boutique conservé, avec recherche et panier |
| Fiche d'une demande (administration) : tableau des propositions | Une ligne par proposition, mêmes colonnes : place pour les remarques, les fichiers et les formulaires |
| Paiement sur mobile : liste déroulante des moyens | Cartes à cocher sur tous les écrans : choix visibles d'un coup |
| Nombre de dossiers liés à une commande | Non affiché : l'API ne le donne pas |
| « Enregistrer » sous les photos d'un produit | Non repris : chaque action sur une photo est enregistrée aussitôt |
| Page d'erreur : référence d'incident, numéro WhatsApp | Non repris : inventés ; un bouton mène à l'aide |
| État du service : fret, douane, Mobile Money | Non repris : rien ne les mesure |
| « De la Chine jusqu'à vous » : tarifs et délais | Non repris : aucun tarif ni délai promis publiquement |
| Listes de l'administration sur mobile : bloc par bloc ou lignes selon les maquettes | Lignes à filets partout, badge en haut à droite, boutons sur toute la largeur |
| Marge par catégorie | Reprise : la marge de la catégorie passe avant la marge par défaut |
| Marge grossiste, visibilité « Grossistes uniquement » | Non reprises : le prix grossiste se fixe seulement dans le devis |
| Acompte minimum | Repris, désactivé par défaut ; le solde est dû avant l'expédition |
| Nom de plateforme | Non repris : il ne se règle pas |
| Import CSV, publication de plusieurs produits | Repris : 200 lignes par fichier, 50 produits par publication ; sans nom d'import ni choix de source |
| Volume unitaire à la création d'un produit | Non repris : la base ne le stocke pas |
| Droits résumés par rôle | Repris, calculés depuis les vraies permissions ; le détail s'ouvre avec « Modifier les permissions » |
| Champs modifiables dans l'extension Chrome | Non repris : la relecture se fait sur la plateforme |
| Recherche dans les imports et le journal | Reprise ; dans le journal, elle remplace le filtre « Utilisateur » |
| Fiche produit : couleur et taille | Reprises : tirées du nom des variantes (« Noir / M ») ou de leurs options (`utils/variantOptions.ts`) ; la vignette vient de la photo liée aux variantes (`image_id`) |
| Fiche produit : guide des tailles | Non repris : la base ne stocke pas de mesures |
| Fiche produit : points clés | Les quatre premières caractéristiques du produit |
| Fiche produit : « panacher les couleurs et tailles pour atteindre le minimum » | Non repris : le minimum s'applique à chaque variante |
| Fiche produit : contrôle en entrepôt, poids volumétrique, confirmation écrite | Non repris : aucune décision métier ne le promet |
| Créer une expédition, préparer un achat | En cartes comme les maquettes ; devise du coût et description pour le fournisseur ajoutées, car utiles |

Le panier peut rester dans le navigateur puis devenir une demande (`inquiries`), sans nouvelle table.

Les prompts des écrans de l'espace client sont dans [prompts-stitch.md](prompts-stitch.md).

Les prompts des fonctions qui n'existent pas encore sont dans [prompts-stitch-nouvelles-fonctions.md](prompts-stitch-nouvelles-fonctions.md).

Les écrans codés sans maquette sont listés dans [ecrans-sans-maquette.md](ecrans-sans-maquette.md).
