# Prompts Stitch : espace client

Prompts utilisés le 28 décembre 2026 dans « Chine Express RDC Marketplace » pour les cinq écrans ci-dessous.
Les maquettes obtenues sont dans [stitch/](stitch/) et intégrées à l'application.

Pour un nouvel écran, coller le prompt dans ce projet, sans en créer d'autre : l'API de Stitch a refusé la génération
(« Precondition check failed »).

Commencer chaque prompt par ce texte :

> Espace client Chine Express RDC, en français, avec la charte du projet. Même en-tête que « Mes paiements ».
> Menu : Aperçu, Demandes, Devis, Commandes, Paiements, Messages, Notifications, Profil. Sur ordinateur, menu à gauche ;
> sur mobile 390 px, onglets défilants et barre basse Accueil, Catalogue, Panier, Aide, Compte. Boutons d'au moins 44 px.
> Pas de favoris, pas de dégradé, pas de chiffres décoratifs.

## Mes commandes

> Écran « Mes commandes ». Liste déroulante de statut. Une carte blanche par commande : numéro, premier article
> « et 2 autres », date, badge de statut, total en USD « hors transport », reste à payer, transport à payer, bouton orange
> « Payer » si un solde est dû. Le transport n'est jamais ajouté au total.

## Mon profil

> Écran « Mon profil » en cartes : « Mes informations » (prénom, nom, e-mail), « Téléphone » (numéro, badge Vérifié ou
> Non vérifié, bouton « Recevoir un code sur WhatsApp », champ code à 6 chiffres), « Mon entreprise » (nom, RCCM, numéro
> impôt), « Mes adresses de livraison » (badge « Par défaut », Modifier, Retirer, « Ajouter une adresse »), « Mot de
> passe » (actuel, nouveau). Bouton « Se déconnecter » en bas. Pas de photo de profil.

## Mes messages

> Écran « Mes messages » : bouton « Écrire à l'équipe », puis une carte par conversation avec sujet, commande liée, dernier
> message sur une ligne, date, badge « Nouveau message », « En attente de réponse », « Répondu » ou « Close ».

## Conversation

> Une conversation ouverte : sujet, badge de statut, lien vers la commande. Bulles de l'équipe à gauche sur gris doux,
> bulles du client à droite sur bleu marine, avec prénom, heure et pièce jointe. Bouton « Messages plus anciens » en haut.
> En bas, zone de texte, « Joindre un fichier » et bouton orange « Envoyer ». Pas d'indicateur « en ligne ».

## Notifications

> Écran « Notifications » : bouton « Tout marquer comme lu », filtre Toutes / Non lues, liste dans une carte blanche avec
> titre, texte court et date. Point orange pour les non lues. Chaque ligne ouvre le dossier concerné.
