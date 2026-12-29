# Prompts Stitch : nouvelles fonctions

État au 29 décembre 2026 : les écrans 43 à 53 sont générés, ordinateur et mobile, et codés d'après leurs maquettes. Rien ne reste à coller dans Stitch.
Les numéros suivent ceux de [ecrans-sans-maquette.md](ecrans-sans-maquette.md).

1. Ouvrir le projet Stitch « Chine Express RDC Marketplace », sans en créer d'autre.
2. Coller un lot. Si Stitch oublie des écrans : « Continue avec les écrans manquants de la liste ».
3. Envoyer ensuite : « Crée la version mobile (390 px) de ces écrans, avec le même contenu. Remplace les tableaux par des cartes. »

## Décisions du 29 décembre 2026

| Sujet | Décision |
|---|---|
| Acompte minimum | Possible, désactivé par défaut : voir [decisions.md](../business/decisions.md) |
| Marge grossiste | Le prix grossiste se fixe seulement dans les devis, jamais dans la boutique |
| Publication groupée | Un produit incomplet reste à relire |

## Lot 1 : imports, marges, journal et rôles (43 à 49)

```text
Projet : Chine Express RDC, plateforme qui achète en Chine et livre en RDC. Crée les écrans ci-dessous dans ce projet, avec son design system. Un écran séparé par numéro, nommé exactement comme indiqué.

Règles communes
- Tout en français. Police Inter : titres 20 px, texte 14 px, petits textes 12 px.
- Marine #142D50 (menu, titres), orange #F26A38 avec texte foncé #172033 (une seule action principale par écran), fond #F3F5F8, cartes blanches, bordures #E5EAF1, coins de 12 px, très peu d'ombre.
- Boutons et champs d'au moins 44 px de haut. Libellé toujours visible au-dessus du champ.
- Statuts en badges avec texte : vert = réussi, jaune = à faire, rouge = problème, gris = clos, bleu clair = en cours.
- La marchandise et le transport international se paient à part : ne jamais les additionner.
- Pas de dégradé, de favoris, de témoignages ni de chiffres décoratifs. N'ajoute aucun champ, bouton ou menu non demandé.
- Données d'exemple réalistes et cohérentes : prix en USD, clients de Kinshasa, Lubumbashi ou Goma.

Cadre : administration, ordinateur 1440 px. Menu marine à gauche, page active en orange, groupes : Tableau de bord ; Ventes (Demandes, Devis, Commandes, Paiements, Remboursements, Messages, Clients) ; Chine et transport (Achats, Fournisseurs, Expéditions, Groupages, Transporteurs) ; Catalogue (Imports, Produits, Catégories, Marge et taux) ; Gestion (Rapport des ventes, Équipe, Rôles, Journal, Réglages).

Écrans à créer

43. « Administration — Imports avec recherche »
Titre « Imports », aide « Produits lus par l'extension Chrome ou importés par fichier, à relire avant le catalogue. », bouton orange « Importer un fichier CSV ». Recherche « Nom du produit ou lien du fournisseur », filtres Statut (À relire, Ajoutés, Rejetés, Tous) et Origine (Extension, Fichier CSV). Une ligne par produit : case à cocher, photo, nom, plateforme (1688, Alibaba), prix du fournisseur, « Importé par… », date, badge, bouton « Relire ». Si un produit est incomplet, le dire en orange : « Photo manquante », « Catégorie manquante ». Montre 3 produits cochés et la barre qui apparaît alors au-dessus de la liste : « 3 produits sélectionnés », « Publier la sélection », « Tout désélectionner ».

44. « Administration — Importer un fichier CSV »
Lien « Imports ». Trois étapes visibles : 1 Fichier, 2 Vérification, 3 Résultat ; l'étape 1 est active. Zone pour déposer ou choisir un fichier (CSV, 500 lignes au plus) et lien « Télécharger le modèle ». Carte « Colonnes attendues » : nom, lien du fournisseur, prix, devise, quantité minimale, catégorie, lien de la photo ; indiquer lesquelles sont obligatoires (nom, prix, devise). Bouton « Vérifier le fichier ».

45. « Administration — Vérification du fichier CSV »
Même page, étape 2 active. Résumé : « 48 lignes lues, 45 prêtes, 3 à corriger ». Filtre « Toutes » ou « À corriger ». Tableau : numéro de ligne, nom, prix du fournisseur, quantité minimale, catégorie, badge (Prête, À corriger) et raison en clair : « Prix manquant », « Catégorie inconnue », « Déjà au catalogue ». Texte : « Les lignes à corriger ne seront pas importées. » Bouton orange « Importer 45 produits », bouton discret « Choisir un autre fichier ».

46. « Administration — Publier plusieurs produits »
Page ouverte depuis la sélection de l'écran 43. Titre « Publier 3 produits », lien « Imports ». Tableau : photo, nom, catégorie (liste déroulante), coût en USD, marge en %, prix de vente proposé en USD. Deux produits sont prêts ; le troisième porte « Photo manquante » et « Restera à relire ». Rappel : « Prix hors transport international. » À droite, résumé : « 2 produits seront visibles dans la boutique, 1 restera à relire », bouton « Publier 2 produits » et bouton « Annuler ».

47. « Administration — Marge et taux par catégorie »
Titre « Marge et taux ». Carte « Marge générale » : marge particulier 30 %, marge grossiste 20 %, arrondi supérieur 0,05 $, bouton « Enregistrer ». Aide : « Grossiste : client avec un compte entreprise. » Carte « Marge par catégorie » : tableau catégorie, marge particulier, marge grossiste, « Modifier » et « Retirer » ; exemple Électronique 25 % et 18 % ; bouton « Ajouter une catégorie ». Une catégorie absente suit la marge générale. Carte « Taux du yuan » : 1 USD = 7,20 CNY. À droite, carte « Exemple » pour un produit d'Électronique qui coûte 10,00 $ : particulier 12,50 $, grossiste 11,80 $, hors transport. Phrase : « La marge saisie sur un produit passe avant celle de sa catégorie, puis la marge générale. »

48. « Administration — Journal des actions avec recherche »
Titre « Journal », aide « Qui a fait quoi, et quand. Rien ne peut y être modifié. » Recherche « Numéro de dossier ou nom d'une personne », filtres Type de dossier, Personne, Du, Au. Une ligne par action : phrase simple (« Paiement PAY-2026-0042 validé »), personne, date et heure, badge du type de dossier. Une ligne est ouverte et montre « Avant » et « Après » (Statut : À vérifier, puis Validé). Pagination.

49. « Administration — Rôles, droits résumés »
Titre « Rôles et permissions », liste déroulante « Rôle affiché » sur « Agent commercial ». Carte « En résumé », quatre lignes avec une phrase et un badge (Tout, En partie, Aucun) : « Ventes : voit et traite les demandes, devis et commandes », « Chine et transport : voit les achats et expéditions, sans les modifier », « Catalogue : voit les produits », « Gestion : aucun accès ». Dessous, « Permissions détaillées » : une section repliable par module avec le nombre de droits accordés (« Devis, 3 sur 4 »). La section Devis est ouverte et montre ses cases à cocher : Voir les devis, Créer des devis, Modifier les devis, Valider et envoyer les devis. Bouton « Enregistrer les permissions ».
```

## Lot 2 : acompte minimum (50 à 52)

```text
Projet : Chine Express RDC, plateforme qui achète en Chine et livre en RDC. Crée les écrans ci-dessous dans ce projet, avec son design system. Un écran séparé par numéro, nommé exactement comme indiqué.

Règles communes
- Tout en français. Police Inter : titres 20 px, texte 14 px, petits textes 12 px.
- Marine #142D50 (menu, titres), orange #F26A38 avec texte foncé #172033 (une seule action principale par écran), fond #F3F5F8, cartes blanches, bordures #E5EAF1, coins de 12 px, très peu d'ombre.
- Boutons et champs d'au moins 44 px de haut. Libellé toujours visible au-dessus du champ.
- Statuts en badges avec texte : vert = réussi, jaune = à faire, rouge = problème, gris = clos, bleu clair = en cours.
- La marchandise et le transport international se paient à part : ne jamais les additionner.
- Pas de dégradé, de favoris, de témoignages ni de chiffres décoratifs. N'ajoute aucun champ, bouton ou menu non demandé.
- Données d'exemple réalistes et cohérentes : prix en USD, clients de Kinshasa, Lubumbashi ou Goma.

Cadre : les écrans 50 et 52 reprennent l'administration sur ordinateur (1440 px, menu marine à gauche, page active en orange). L'écran 51 reprend l'espace client, comme « Payer une commande ».

Écrans à créer

50. « Administration — Réglages, acompte minimum »
Même page « Réglages » que dans ce projet, avec une carte en plus : « Acompte ». Case « Accepter un acompte », champ « Acompte minimum (%) » à 50, aide « Part de la marchandise et des frais à payer avant l'achat en Chine. Le transport n'est pas compris. » Exemple : « Commande de 1 280,00 $ : acompte de 640,00 $ ». Avertissement : « Le solde doit être payé avant la remise au client. » Bouton « Enregistrer ».

51. « Payer une commande, acompte ou total »
Commande CE-2026-8492, marchandise et frais 1 280,00 $. Deux choix à cocher : « Payer l'acompte : 640,00 $ » avec « Reste 640,00 $ à payer avant la remise », et « Payer la totalité : 1 280,00 $ ». Puis moyen de paiement (Mobile Money, Virement bancaire, Espèces), numéro où payer, montant, devise (USD ou CDF), référence, date, « Joindre la preuve », bouton « Envoyer ma déclaration ». Rappel : « Le transport international se paie à part, une fois le poids connu. »

52. « Administration — Commande avec acompte »
Fiche de la commande CE-2026-8492, badge « Acompte reçu ». À droite, carte « Paiement » : marchandise et frais 1 280,00 $, acompte demandé 640,00 $, reçu 640,00 $, solde 640,00 $ en orange, et « Achat en Chine possible ». Carte séparée « Transport international » : « À calculer après la pesée ». À gauche : articles, paiements reçus, historique.
```

## Lot 3 : trouver des produits (53)

```text
Projet : Chine Express RDC, plateforme qui achète en Chine et livre en RDC. Crée l'écran ci-dessous dans ce projet, avec son design system. Un seul écran, nommé exactement comme indiqué.

Règles communes
- Tout en français. Police Inter : titres 20 px, texte 14 px, petits textes 12 px.
- Marine #142D50 (menu, titres), orange #F26A38 avec texte foncé #172033 réservé à la page active du menu, fond #F3F5F8, cartes blanches, bordures #E5EAF1, coins de 12 px, très peu d'ombre.
- Boutons et champs d'au moins 44 px de haut. Libellé toujours visible au-dessus du champ.
- Pas de dégradé, de favoris, de témoignages ni de chiffres décoratifs. N'ajoute aucun champ, filtre, bouton ou menu non demandé.
- N'utilise pas les logos d'Alibaba, d'AliExpress ou de 1688 : écris leur nom en texte.

Cadre : administration, ordinateur 1440 px. Menu marine à gauche, page active en orange, groupes : Tableau de bord ; Ventes (Demandes, Devis, Commandes, Paiements, Remboursements, Messages, Clients) ; Chine et transport (Achats, Fournisseurs, Expéditions, Groupages, Transporteurs) ; Catalogue (Trouver des produits, Imports, Produits, Catégories, Marge et taux) ; Gestion (Rapport des ventes, Équipe, Rôles, Journal, Réglages). Page active : « Trouver des produits ».

Écran à créer

53. « Administration — Trouver des produits »
But : l'équipe cherche un produit chez un fournisseur chinois, l'importe avec l'extension Chrome, puis le relit ici. Les résultats de recherche s'ouvrent sur le site du fournisseur, dans un nouvel onglet : ne montre aucun résultat de recherche dans cette page.

Carte du haut, sur toute la largeur :
- Titre « Trouver des produits », aide « Cherchez chez les fournisseurs, puis importez avec l'extension Chrome. »
- Grand champ « Produit recherché », rempli avec « lampe solaire ». C'est l'élément le plus visible de la page.
- Trois cartes égales côte à côte, chacune avec un nom, une phrase et un bouton marine « Chercher » avec l'icône de lien externe : « Alibaba », « Vente en gros, prix par quantité » ; « AliExpress », « Petites quantités, prix au détail » ; « 1688 », « Prix usine en yuans, recherche en chinois ». Les trois boutons ont la même importance.
- Dessous, une ligne d'aide : « L'anglais donne souvent plus de résultats sur Alibaba et AliExpress. Pour 1688, traduisez en chinois, puis collez le résultat ici. » Les mots « traduisez en chinois » sont un lien.

Sous cette carte, deux colonnes :
- À gauche, large, carte « À relire (12) », aide « Derniers produits envoyés par l'extension. », bouton discret « Tous les imports ». Cinq lignes entièrement cliquables : photo, nom, puis une ligne grise avec site, prix du fournisseur, « Importé par… » et date. Exemples : « Lampe solaire LED étanche 100 W », Alibaba, 4,50 USD ; « Sac à dos ordinateur 15,6 pouces », AliExpress, 8,20 USD ; « 太阳能户外庭院灯 », 1688, 18,00 CNY, avec « Photo manquante » en orange foncé #AA3703 ; « Écouteurs sans fil Bluetooth », Alibaba, 3,10 USD ; « Mixeur portable USB », 1688, 32,00 CNY.
- À droite, étroite, carte « Importer un produit », trois étapes numérotées : « Cherchez, puis ouvrez la fiche du produit choisi. », « Cliquez sur l'extension « Chine Express Import », puis sur « Importer ». », « Revenez ici pour le relire et l'ajouter au catalogue. » Dessous, en gris : « L'extension s'utilise dans Chrome, sur ordinateur. »
```
