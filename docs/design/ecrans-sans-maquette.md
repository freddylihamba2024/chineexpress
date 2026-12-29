# Écrans sans maquette Stitch

Liste établie le 29 décembre 2026 en comparant [stitch/](stitch/) aux pages du site.
Ces écrans sont codés et fonctionnent ; une maquette servirait à revoir leur apparence, pas leur fonctionnement.

Les numéros ne changent pas : ils servent de référence. La colonne « Décision » est vide tant que rien n'est décidé
(exemples : maquette Stitch, garder tel quel, modifier directement).

## Espace client

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 1 | Mes demandes (liste) | `/compte/demandes` | Maquette Stitch adaptée |
| 2 | Fiche d'une demande | `/compte/demandes/:id` | Maquette Stitch adaptée |
| 3 | Mes devis (liste) | `/compte/devis` | Maquette Stitch adaptée |
| 4 | Payer une commande (formulaire) | `/compte/paiements/nouveau` | Maquette Stitch adaptée |
| 5 | Fiche d'un paiement | `/compte/paiements/:id` | Maquette Stitch adaptée |
| 6 | Nouveau message | `/compte/messages/nouveau` | Maquette Stitch adaptée |
| 7 | Mot de passe oublié | `/mot-de-passe-oublie` | Maquette Stitch adaptée, dans le cadre commun à la connexion |

## Boutique

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 8 | Page introuvable | toute adresse inconnue | Maquette Stitch adaptée |
| 9 | Page d'erreur | affichée en cas de panne | Maquette Stitch adaptée |
| 10 | Section animée « De la Chine jusqu'à vous » | `/` | Maquette reçue, non reprise : tarifs et délais inventés ; section animée conservée |
| 11 | Mur de produits de l'accueil | `/` | Maquette reçue, non reprise : montre une grille du catalogue ; mur animé conservé |
| 12 | État du service (page technique) | `/etat` | Mise en page reprise ; seuls les vrais contrôles (API, base) sont affichés |

## Administration : ventes

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 13 | Demandes (liste) | `/admin/demandes` | Maquette Stitch adaptée |
| 14 | Fiche d'une demande | `/admin/demandes/:id` | Maquette Stitch adaptée |
| 15 | Commandes (liste) | `/admin/commandes` | Maquette Stitch adaptée |
| 16 | Fiche d'une commande | `/admin/commandes/:id` | Maquette Stitch adaptée |
| 17 | Saisie d'un paiement | `/admin/paiements/nouveau` | Maquette Stitch adaptée ; le paiement reste « À vérifier » |
| 18 | Remboursements | `/admin/remboursements` | Maquette Stitch adaptée |
| 19 | Messages (liste) | `/admin/messages` | Maquette Stitch adaptée |
| 20 | Conversation avec un client | `/admin/messages/:id` | Maquette Stitch adaptée |
| 21 | Fiche d'un client | `/admin/clients/:id` | Maquette Stitch adaptée |

## Administration : Chine et transport

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 22 | Fiche d'un fournisseur | `/admin/fournisseurs/:id` | Maquette Stitch adaptée ; date du contrôle absente de l'API |
| 23 | Création d'un achat | `/admin/achats/nouveau` | Maquette Stitch adaptée |
| 24 | Fiche d'un achat | `/admin/achats/:id` | Maquette Stitch adaptée |
| 25 | Création d'une expédition | `/admin/expeditions/nouveau` | Maquette Stitch adaptée |
| 26 | Fiche d'une expédition | `/admin/expeditions/:id` | Maquette Stitch adaptée |
| 27 | Fiche d'un groupage | `/admin/groupages/:id` | Maquette Stitch adaptée |
| 28 | Transporteurs | `/admin/transporteurs` | Maquette Stitch adaptée |

## Administration : catalogue

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 29 | Imports (liste) | `/admin/imports` | Maquette Stitch adaptée, avec recherche, sélection et « Nouvel import CSV » |
| 30 | Relecture d'un produit importé | `/admin/imports/:id` | Mise en page reprise ; un import contient un seul produit, donc sans liste d'articles ; la publication de plusieurs produits a sa page (46) |
| 31 | Création d'un produit | `/admin/produits/nouveau` | Maquette Stitch adaptée : fournisseur, prix, quantité et poids dès la création ; volume non repris |
| 32 | Modification d'un produit (photos, variantes, prix) | `/admin/produits/:id` | Maquette Stitch adaptée |
| 33 | Catégories | `/admin/categories` | Maquette Stitch adaptée ; la marge par catégorie se règle dans « Marge et taux » |
| 34 | Marge et taux | `/admin/prix` | Maquette Stitch adaptée, avec marge par catégorie ; marge grossiste non reprise |

## Administration : gestion

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 35 | Rapport des ventes | `/admin/rapport` | Maquette Stitch adaptée |
| 36 | Journal des actions | `/admin/journal` | Maquette Stitch adaptée (Stitch n° 38), avec recherche |
| 37 | Réglages | `/admin/reglages` | En-tête repris (Stitch n° 39) ; réglages réels conservés, sans nom de plateforme |
| 38 | Notifications de l'équipe (page reprise de l'espace client) | `/admin/notifications` | Modifié directement : titre et filtres en carte, type du dossier affiché |
| 39 | Profil de l'équipe (page reprise de l'espace client) | `/admin/profil` | Modifié directement : deux colonnes, téléphone et session à droite |

## Partenaire Chine

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 40 | Demandes (liste) | `/partenaire/demandes` | Maquette Stitch adaptée |
| 41 | Achats (liste) | `/partenaire/achats` | Modifié directement : demande, référence du fournisseur, retard et « Mettre à jour » |

## Extension Chrome

| N° | Écran | Emplacement | Décision |
|---|---|---|---|
| 42 | Fenêtre de l'extension | `extension/` | Maquette Stitch adaptée ; la relecture reste sur la plateforme, sans champs modifiables dans la fenêtre |

## Maquette ordinateur seulement

La version mobile de ces écrans avait été adaptée sans maquette ; la plupart en ont une depuis le 29 décembre 2026.

| Lettre | Écran | Adresse | Décision |
|---|---|---|---|
| A | Vérification des paiements | `/admin/paiements` | Maquette mobile adaptée (Stitch F) |
| B | Clients | `/admin/clients` | Maquette mobile adaptée (Stitch E) |
| C | Fournisseurs | `/admin/fournisseurs` | Modifié directement : deux filtres par ligne sur mobile |
| D | Approvisionnement (achats) | `/admin/achats` | Maquette mobile adaptée (Stitch G) |
| E | Expéditions | `/admin/expeditions` | Maquette mobile adaptée (Stitch H) |
| F | Groupage | `/admin/groupages` | Modifié directement : le badge passe sous le texte sur mobile |
| G | Utilisateurs et rôles | `/admin/equipe`, `/admin/roles` | Maquettes adaptées (Stitch n° 36 et 37) ; permissions détaillées conservées |
| H | Centre d'aide | `/aide` | Maquette mobile adaptée (Stitch A), avec recherche dans les questions |

## Reste à décider

Les 42 écrans et les 8 versions mobiles ont tous une décision.

## Nouvelles fonctions (43 à 55)

Prompts : [prompts-stitch-nouvelles-fonctions.md](prompts-stitch-nouvelles-fonctions.md).

| N° | Écran | Adresse | Décision |
|---|---|---|---|
| 43 | Imports avec recherche | `/admin/imports` | Maquette Stitch adaptée |
| 44 | Importer un fichier CSV | `/admin/imports/csv` | Maquette Stitch adaptée |
| 45 | Vérification du fichier CSV | `/admin/imports/csv` | Maquette Stitch adaptée |
| 46 | Publier plusieurs produits | `/admin/imports/publier` | Maquette Stitch adaptée |
| 47 | Marge et taux par catégorie | `/admin/prix` | Maquette Stitch adaptée, sans marge grossiste |
| 48 | Journal avec recherche | `/admin/journal` | Maquette Stitch adaptée |
| 49 | Rôles, droits résumés | `/admin/roles` | Maquette Stitch adaptée ; permissions détaillées derrière le bouton |
| 50 | Réglages, acompte minimum | `/admin/reglages` | Maquette Stitch adaptée ; désactivé par défaut |
| 51 | Payer une commande, acompte ou total | `/compte/paiements/nouveau` | Maquette Stitch adaptée |
| 52 | Commande avec acompte | `/admin/commandes/:id` | Maquette Stitch adaptée |
| 53 | Trouver des produits | `/admin/trouver` | Maquette Stitch adaptée |
| 54 | Carte « Gain réel » d'une commande | `/admin/commandes/:id` | Codée sans maquette, à décider |
| 55 | Carte « Gain réel par commande » du rapport | `/admin/rapport` | Codée sans maquette, à décider |

Les numéros des titres Stitch ne suivent pas toujours ceux de ce document : se fier au nom de l'écran.
