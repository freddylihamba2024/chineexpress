# Prompts Stitch : écrans manquants

Couvre les écrans 1 à 42 et A à H de [ecrans-sans-maquette.md](ecrans-sans-maquette.md), avec les mêmes numéros.
Le contenu décrit vient du code actuel.

1. Ouvrir le projet Stitch « Chine Express RDC Marketplace », sans en créer d'autre.
2. Coller un lot à la fois. Chaque bloc est complet, règles communes comprises.
3. Si Stitch oublie des écrans, envoyer : « Continue avec les écrans manquants de la liste ».
4. Pour les lots 1 à 9, sauf l'écran 42, envoyer ensuite : « Crée la version mobile (390 px) de ces écrans, avec le même contenu. Remplace les tableaux par des cartes. »

Écrans proposés en priorité : 4 (lot 1), 14 et 16 (lot 3), 20 (lot 4), 32 (lot 7) et 35 (lot 8).

## Lot 1 : Espace client (1 à 7)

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

Cadre : espace client. Même en-tête de boutique et même menu que l'écran « Mes paiements » : Aperçu, Demandes, Devis, Commandes, Paiements, Messages, Notifications, Profil. L'écran 7 reprend plutôt le cadre de « Connexion / Inscription ».

Écrans à créer

1. « Mes demandes »
Une carte par demande : numéro, premier article « et 2 autres », date, badge (Nouvelle, En étude, Recherche fournisseur, Devis envoyé, Acceptée, Commandée, Refusée, Annulée). Pagination.

2. « Détail d'une demande »
Lien « Mes demandes », numéro, badge, date d'envoi et phrase qui explique le statut. Cartes : « Devis » (numéro, validité, montant, badge) ; « Articles demandés » (photo, nom, note, quantité) avec le message du client ; « Photos et documents » avec bouton d'ajout. En bas, bouton discret « Annuler ma demande ».

3. « Mes devis »
Une carte par devis : numéro, demande liée, « Valable jusqu'au… », total en USD, badge (Envoyé, Accepté, Refusé, Expiré, Retiré). Un devis à accepter doit se repérer tout de suite.

4. « Payer une commande »
Choix de la commande, puis « Que payez-vous ? » (Marchandise et frais, ou Transport international) et « Moyen de paiement » (Mobile Money, Virement bancaire, Espèces). Étape 1, « Payez 450,00 $, soit environ 1 260 000 FC » : encadré avec le numéro ou compte et le bénéficiaire. Étape 2, « Déclarez votre paiement » : montant payé, devise (USD ou CDF), référence de la transaction, date, « Joindre la preuve ». Avertissement : « N'envoyez jamais votre code secret. » Bouton « Envoyer ma déclaration ». Aucun champ de carte bancaire.

5. « Détail d'un paiement »
Numéro, badge (En vérification, Validé, Rejeté, Retiré, Remboursé), phrase d'explication, lien vers la commande. Montant en grand, puis objet, moyen, valeur en dollars, référence, date. Carte « Preuve de paiement ». Bouton discret « Retirer cette déclaration ». Montre l'état « En vérification ».

6. « Écrire à l'équipe »
Formulaire court : sujet, commande concernée (facultatif), message, « Joindre un fichier », bouton « Envoyer ».

7. « Choisir un mot de passe »
Montre les deux étapes. Étape 1 : « E-mail ou numéro WhatsApp », texte « Nous envoyons un code à l'adresse e-mail de votre compte », bouton « Recevoir un code ». Étape 2 : code à 6 chiffres valable 15 minutes, nouveau mot de passe (au moins 8 caractères), bouton « Enregistrer le mot de passe », lien « Demander un autre code ». Lien « Retour à la connexion ».
```

## Lot 2 : Boutique (8 à 12)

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

Cadre : écrans 8, 9 et 12 centrés, avec le logo et sans menu. Écrans 10 et 11 : sections de la page d'accueil, avec l'en-tête de la boutique.

Écrans à créer

8. « Page introuvable »
Logo, titre « Page introuvable », une phrase d'aide, bouton « Retour à l'accueil ».

9. « Page d'erreur »
Logo, titre « Une erreur est survenue », une phrase rassurante, bouton « Recharger la page ».

10. « De la Chine jusqu'à vous »
Image fixe d'une section animée. Carte sobre de la Chine à la RDC, avec un trajet en avion et un trajet en bateau, légende « Par avion » et « Par bateau ». Cinq étapes numérotées : 1. Votre demande et le devis ; 2. Achat en Chine ; 3. Préparation ; 4. Avion ou bateau ; 5. Livraison en RDC. Une phrase courte par étape, étape 4 active en orange, petit bouton pause.

11. « Accueil, mur de produits »
Image fixe du haut de l'accueil. À gauche : « Tout ce dont votre business a besoin, directement depuis la Chine. », une phrase, boutons « Explorer les produits » et « Achat en gros », trois points : Devis avant commande, Transport calculé séparément, Particuliers et grossistes. À droite : trois colonnes de produits qui défilent (photo, nom, prix ou « Prix sur devis »), coupées en haut et en bas. Petit bouton pause.

12. « État du service »
Page technique très simple : « API » et « Base de données » avec badge Opérationnel ou Indisponible, bouton « Vérifier à nouveau ».
```

## Lot 3 : Administration : demandes et commandes (13 à 16)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

13. « Administration — Demandes »
Recherche « Numéro, client ou produit », filtre par statut. Ligne : numéro et client, premier article (+ 2), date, responsable ou « Sans responsable », partenaire en Chine, badge (Nouvelle, En étude, Recherche fournisseur, Devis envoyé, Acceptée, Commandée, Refusée, Annulée).

14. « Administration — Détail d'une demande »
En-tête : numéro, badge, client, date, bouton principal « Préparer un devis ». À gauche : « Articles demandés » (photo, quantité, caractéristiques, note, lien) ; « Devis » ; « Propositions des fournisseurs », avec la mention « Jamais visibles par le client » : fournisseur, prix par pièce en yuans, quantité, minimum, délai, validité, badge (À étudier, Retenue, Écartée), boutons « Retenir » et « Écarter », et « Ajouter une proposition ». Les propositions doivent se comparer facilement. Puis « Fichiers du client ». À droite : « Suivi » (responsable, recherche en Chine, bouton « Confier »), « Étape » (nouvelle étape, motif envoyé au client si fermeture), « Destination ».

15. « Administration — Commandes »
Recherche, filtres par étape et par paiement. Ligne : numéro et client, premier article, date, mention « Transport à fixer » si besoin, total en USD, badge de paiement (Non payée, Payée en partie, Payée) et badge d'étape (En attente de paiement, Confirmée, Achat en Chine, En préparation, Prête à expédier, En transport, Arrivée en RDC, En livraison, Terminée, En pause, Annulée).

16. « Administration — Détail d'une commande »
En-tête : numéro, deux badges, client, téléphone, date, lien vers le devis. À gauche : « Articles » (photo, quantité × prix, total de ligne), « Note et adresse » (note interne invisible pour le client, adresse de livraison), « Historique » daté. À droite, dans deux cartes bien séparées : « Marchandise et frais » (marchandise, frais de service, total, payé, reste à payer) et « Transport international » (prix, payé, reste à payer, ou « Prix à fixer après la pesée »). Puis « Livraison », « Actions » (Fixer le prix du transport, Corriger l'étape ou mettre en pause, Annuler la commande en rouge) et « Dossiers liés » (Paiements, Saisir un paiement reçu, Achats, Préparer un achat, Expéditions, Créer une expédition).
```

## Lot 4 : Administration : paiements, messages, client (17 à 21)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

17. « Administration — Saisir un paiement reçu »
Retour à la commande, numéro et client. Rappel des deux restes à payer, séparés : marchandise et frais, transport. Formulaire : objet, moyen de paiement, montant, devise (USD ou CDF), référence (obligatoire sauf en espèces), date, justificatif. Aide : « Il restera À vérifier jusqu'à sa confirmation. » Bouton « Enregistrer le paiement ».

18. « Administration — Remboursements »
Aide : « Un remboursement se demande depuis un paiement confirmé. » Filtre par statut. Ligne : montant et commande, paiement, motif, demandeur et date, badge (À approuver ; Approuvé, à verser ; Versement en cours ; Versé ; Refusé ; Échoué). Boutons selon le statut : Approuver, Refuser, Argent versé, Échec. Montre une ligne avec le formulaire « Argent versé » ouvert (référence du versement, bouton Confirmer).

19. « Administration — Messages »
Recherche « Client, sujet ou commande », filtre par statut. Ligne : client et sujet, commande, date, responsable, dernier message sur une ligne, badge « Nouveau » ou « 3 nouveaux », et badge À répondre, Répondue ou Close.

20. « Administration — Conversation »
À gauche, une grande carte : client et commande en liens, bouton « Messages plus anciens », messages du client à gauche sur gris, réponses de l'équipe à droite sur marine, avec prénom, heure et pièce jointe. En bas : « Écrivez votre réponse au client… », « Joindre un fichier », bouton « Envoyer ». À droite, « Suivi » : responsable, bouton « Confier », « Clore la conversation ». Pas d'indicateur « en ligne ».

21. « Administration — Fiche client »
En-tête : entreprise, nom du contact, badge (Actif, En attente, Suspendu, Fermé), boutons « Ses demandes » et « Ses commandes ». À gauche : « Coordonnées » (téléphone vérifié, e-mail, RCCM, numéro d'impôt, inscription, dernière connexion) et « Adresses ». À droite : « Activité » (demandes, commandes, total payé, dernière commande) et « Actions » (Envoyer une notification, Suspendre le compte en rouge).
```

## Lot 5 : Administration : fournisseurs et achats (22 à 24)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

22. « Administration — Fiche fournisseur »
En-tête : nom, badges de vérification (Non vérifié, En vérification, Vérifié, Refusé) et de statut (Actif, Inactif, Bloqué), ville, plateforme, lien du profil, bouton « Ses achats ». À gauche : « Fiche » (nom, type, ville, lien du profil, notes, site, identifiant sur la plateforme) avec la liste « Contacts » (nom, téléphone, e-mail, messagerie, identifiant, « Ajouter un contact ») ; « Produits liés » (produit, prix par pièce, minimum, délai, « Préféré », Modifier, « Lier un produit »). À droite, « Contrôle » : vérification et statut, avec l'aide « Un fournisseur bloqué ne peut plus recevoir d'achat ».

23. « Administration — Préparer un achat »
Retour à la commande, numéro et client. Champs : fournisseur (recherche), devise (yuan ou dollar), transport en Chine, référence chez le fournisseur, marchandise prête le, partenaire en Chine. « Articles à acheter » : pour chaque article, quantité commandée en rappel, description pour le fournisseur, quantité, coût par pièce. « Total de l'achat » bien visible, bouton « Enregistrer le brouillon ».

24. « Administration — Détail d'un achat »
En-tête : numéro, badge de l'achat (Brouillon, À approuver, Approuvé, Envoyé au fournisseur, Payé en partie, Payé, En cours, Reçu, Annulé) et badge d'avancement (En attente, Paiement du fournisseur, Commande confirmée, En préparation, Marchandise prête, En attente d'expédition, Expédiée, Difficulté signalée), fournisseur et commande en liens. À gauche : articles et coûts ; « Versements au fournisseur » (total, déjà versé, puis montant, moyen, référence, date, reçu et badge de chaque versement, « Ajouter un versement ») ; « Fichiers » ; historique. À droite : « Actions » (étape suivante en orange, Annuler l'achat en rouge), « Avancement en Chine », « Suivi » (partenaire). Montre l'état « Approuvé ».
```

## Lot 6 : Administration : transport (25 à 28)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

25. « Administration — Créer une expédition »
Retour à la commande, numéro et client. Champs : transport (Aérien, Maritime, Routier, Multimodal, Autre), transporteur, numéro de suivi, coût payé au transporteur (invisible pour le client), devise du coût, départ prévu, arrivée prévue. « Colisage » : pour chaque article, quantité, colis, poids total en kg, volume total en m³. Bouton « Créer l'expédition ».

26. « Administration — Détail d'une expédition »
En-tête : numéro, badge (En préparation, Prise en charge, En transit, En douane, Arrivée en RDC, En livraison, Remise au client, Incident, Annulée), client, commande et groupage en liens. À gauche : « Contenu » (articles, pièces, poids, volume) ; « Livraison au client » (adresse, date, livreur, frais, badge, boutons Partie en livraison, Changer la date, Confirmer la remise) ; « Modifier l'expédition » replié ; « Fichiers » ; « Historique » daté avec lieu. À droite : « Suivi » (étape, lieu, date, message visible par le client, bouton « Ajouter au suivi ») et « Transport » (mode, transporteur, suivi, mesures, coût, départ, arrivée).

27. « Administration — Détail d'un groupage »
Un groupage réunit les expéditions de plusieurs clients. En-tête : numéro, badge (Ouvert, Clôturé, Parti, Arrivé, Annulé), mode et transporteur. À gauche : « Expéditions » (numéro et client, commande, poids et volume, part du coût, Retirer), « Ajouter une expédition », « Modifier » (transport, transporteur, date limite, notes). À droite : « Résumé » (nombre d'expéditions, mesures, coût total, date limite) et « Actions » (Clôturer avec le coût total, Annuler le groupage en rouge). Montre l'état « Ouvert ».

28. « Administration — Transporteurs »
Bouton « Nouveau transporteur ». Ligne : nom, transport, contact, téléphone, e-mail, badge Actif ou Inactif, bouton Modifier. Montre une ligne avec son formulaire ouvert : nom, transport, contact, téléphone, e-mail, site, statut, notes.
```

## Lot 7 : Administration : catalogue (29 à 34)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

29. « Administration — Imports »
Filtre : À relire, Ajoutés, Rejetés, Tous. Ligne : photo, titre du produit, plateforme (Alibaba, AliExpress, 1688), prix fournisseur, date, badge, bouton « Relire » si le produit est à relire.

30. « Administration — Relire un import »
Titre « Relire l'import n° 12 », plateforme, fournisseur, date, lien « Page du fournisseur ». Blocs à la suite : « Fiche » (nom, catégorie, marque, résumé, description) ; « Prix de vente » (marge en %, « Recalculer les prix », puis par palier : quantité, votre prix en USD, « Coût 3,20 $ · gain 0,95 $ ») ; « Photos » à choisir, 8 au plus ; « Variantes » (noms, poids par pièce) ; « Caractéristiques » (nom, valeur). Barre d'actions fixe en bas : « Ajouter et publier » en orange, « Ajouter en brouillon », « Rejeter ».

31. « Administration — Nouveau produit »
Une seule carte « Identité » : nom, catégorie, marque, référence interne, résumé, description. Aide : « Les photos, les variantes et les prix s'ajoutent ensuite. » Bouton « Créer le brouillon ».

32. « Administration — Modifier un produit »
En-tête : nom, badge (Brouillon ou Publié), lien « Voir dans la boutique », boutons « Retirer de la vente » et « Archiver ». À gauche : « Identité » (mêmes champs que l'écran 31) ; « Photos » en grille (badge « Principale », « En principale », « Supprimer », « Ajouter une photo ») ; « Variantes et prix » : une ligne repliable par variante avec son prix, dont une ouverte (nom, référence, prix indicatif en USD, minimum de commande, poids, « Disponible à la vente », puis « Prix par quantité » : à partir de, prix par pièce, « Ajouter un palier ») et « Ajouter une variante » ; « Caractéristiques ». À droite : « Liens d'origine » avec la mention « Jamais visibles par le client », et « Fournisseurs » avec leur prix. Chaque carte a son bouton « Enregistrer ».

33. « Administration — Catégories »
Bouton « Nouvelle catégorie ». Ligne : image, nom, « Dans Électronique », nombre de produits, badge Actif ou Inactif, Modifier, Changer l'image, Supprimer (seulement sans produit). Les sous-catégories doivent se lire comme telles.

34. « Administration — Marge et taux »
Deux cartes. « Marge » : marge en %, arrondi supérieur, aide « Appliquée au prix du fournisseur, hors transport ». « Taux du yuan » : « 1 USD = … yuans (CNY) », aide « L'ancien taux est conservé dans l'historique ». Un bouton « Enregistrer » par carte.
```

## Lot 8 : Administration : gestion (35 à 39)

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
Liste = titre, recherche, filtres déroulants, lignes cliquables, pagination. Fiche = lien de retour, titre avec badges, contenu à gauche (2/3), actions et résumé à droite (1/3). Les actions secondaires ouvrent un petit formulaire sur place.

Écrans à créer

35. « Administration — Rapport des ventes »
Dates « Du » et « Au », bouton « Afficher ». Quatre chiffres : Encaissé net, Commandes confirmées, Ventes confirmées, Remboursé. À gauche : « Encaissé par jour », graphique en barres marine à une seule série, une barre survolée en orange avec date, montant et nombre de paiements ; « Produits les plus vendus » (nom, pièces, montant). À droite : « Ventes confirmées » (marchandise, frais de service, autres frais, total), « Encaissé » (marchandise et frais, transport, remboursé, net), « Versé aux fournisseurs » (par devise).

36. « Administration — Journal »
Aide : « Qui a fait quoi, et quand. Rien ne peut y être modifié. » Filtre par type de dossier. Ligne : action en clair avec lien vers le dossier, date, auteur, adresse IP, « Voir le détail » repliable. Montre une ligne ouverte avec « ancienne valeur → nouvelle valeur ».

37. « Administration — Réglages »
Cartes, chacune avec son bouton « Enregistrer » : « Contact » (téléphone, WhatsApp, e-mail, adresse) ; « Taux du franc congolais » ; « Où les clients paient » (liste : moyen, nom affiché, numéro ou compte et bénéficiaire, « Ajouter un compte ») ; « Durée des devis » (jours) ; « Remise de la marchandise » (case « Exiger le paiement du transport avant de remettre la marchandise ») ; « Tarifs de fret » (tableau : transport, destination, marchandise, unité, prix par unité, prix minimum, jours au moins, jours au plus) ; « Villes livrées » (ajouter une ville ou une province).

38. « Administration — Notifications »
Filtres Toutes et Non lues, bouton « Tout marquer comme lu ». Liste dans une carte : titre, texte court, date, point orange si non lue. Exemples : nouvelle demande, paiement à vérifier, message d'un client. Page ouverte depuis une cloche, sans entrée dans le menu.

39. « Administration — Mon profil »
Cartes : « Mes informations » (prénom, nom, e-mail), « Téléphone » (numéro, badge Vérifié), « Mot de passe » (actuel, nouveau). Bouton « Se déconnecter ». Ni adresses, ni entreprise, ni photo.
```

## Lot 9 : Partenaire Chine et extension (40 à 42)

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

Cadre des écrans 40 et 41 : espace partenaire Chine, même structure que « Partenaire Chine — Tableau de bord ». Menu : Tableau de bord, Demandes, Achats. Ne jamais afficher le nom, le téléphone ou la ville d'un client, ni le prix de vente ou la marge.
Cadre de l'écran 42 : petite fenêtre d'extension Chrome, 400 px de large, sans menu.

Écrans à créer

40. « Partenaire Chine — Demandes à traiter »
Aide : « Trouvez un fournisseur et proposez un prix. » Recherche « Numéro ou produit », filtre par statut. Ligne : numéro et premier article (+ 2), date, badge (Nouvelle, En étude, Recherche fournisseur, Devis envoyé).

41. « Partenaire Chine — Achats à réaliser »
Recherche « Achat ou fournisseur », filtre par avancement. Ligne : numéro et fournisseur, premier article, « Prêt le… », montant d'achat en yuans, badge (En attente, Paiement du fournisseur, Commande confirmée, En préparation, Marchandise prête, En attente d'expédition, Expédiée, Difficulté signalée).

42. « Extension Chrome — Chine Express Import »
Fenêtre ouverte sur une fiche produit d'un fournisseur. En-tête : logo et « Chine Express Import ». Contenu défilant : encadré jaune « Non trouvé : poids. », titre du produit, « Alibaba n° 16012345 » et fournisseur, photos en vignettes, « Votre prix de vente (marge 30 %) » mis en avant par quantité, « Prix du fournisseur » par quantité, « Commande » (minimum, poids par pièce), « Variantes » en étiquettes, « Caractéristiques (14) » repliées. Pied fixe : « Rien n'est publié avant votre relecture. », bouton orange « Importer », petit bouton « Copier le diagnostic ».
```

## Lot 10 : Versions mobiles manquantes (A à H)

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

Cadre : versions mobiles, 390 px de large, d'écrans qui existent déjà sur ordinateur dans ce projet. Garde leur contenu et leurs statuts. Administration : barre du haut avec bouton Menu, « Administration » et cloche ; le menu s'ouvre en panneau. Remplace chaque tableau par des cartes empilées, sans défilement horizontal. Les filtres passent sous la recherche et une fiche s'ouvre en pleine page.

Écrans à créer

A. « Administration — Vérification des paiements (mobile) »
Carte : numéro, client, commande, objet, moyen, montant, date, badge. Montre aussi la fiche ouverte : preuve agrandissable, montants, puis « Valider le paiement » et « Rejeter ».

B. « Administration — Clients (mobile) »
Carte : client, type, téléphone, ville, nombre de commandes, badge.

C. « Administration — Fournisseurs (mobile) »
Carte : nom, type, ville, plateforme, badges de vérification et de statut. Bouton « Ajouter un fournisseur ».

D. « Administration — Approvisionnement (mobile) »
Carte : numéro d'achat, commande, fournisseur, partenaire, montant, badge.

E. « Administration — Expéditions (mobile) »
Carte : numéro, client, commande, mode, transporteur, arrivée prévue, badge.

F. « Administration — Groupage (mobile) »
Carte : numéro, mode, transporteur, nombre d'expéditions, poids et volume, date limite, badge.

G. « Administration — Utilisateurs et rôles (mobile) »
Utilisateurs en cartes : nom, rôle, téléphone, dernière connexion, badge. Rôles : une section repliable par module, avec des cases à cocher, à la place de la grille.

H. « Centre d'aide (mobile) »
En-tête et barre basse de la boutique (Accueil, Catalogue, Panier, Aide, Compte). Questions repliables, puis contact par WhatsApp, téléphone et e-mail.
```
