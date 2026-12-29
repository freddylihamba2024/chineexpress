# Prompts Stitch

Écrans déjà générés et importés dans [stitch/](stitch/). Les prompts sont gardés pour pouvoir les refaire.

À coller dans le projet Stitch **« Chine Express RDC Marketplace »**, un prompt à la fois.
Garder exactement le titre indiqué comme nom d'écran : il sert à retrouver l'écran lors de l'import.
Pour les écrans « desktop + mobile », envoyer ensuite : « Crée la version mobile (390 px) de cet écran, avec le même contenu ».

## 1. Partenaire Chine — Tableau de bord (desktop + mobile)

> Crée l'écran « Partenaire Chine — Tableau de bord » en français, avec le design system du projet et la même structure que « Administration — Tableau de Bord ». Utilisateur : le partenaire en Chine qui recherche les produits, propose des prix fournisseurs et achète la marchandise. Barre latérale : mention « Espace partenaire Chine », liens Tableau de bord (actif), Demandes assignées, Mes propositions, Achats en cours, Notifications, Mon profil. Contenu : 4 indicateurs (Demandes à traiter, Propositions envoyées, Achats à effectuer, Achats en cours) ; tableau « Demandes à traiter » avec Référence, Produit et vignette, Quantité, Date de réception, Statut, bouton « Proposer un prix » ; bloc « Achats à mettre à jour » avec 3 achats, leur statut et un bouton « Mettre à jour ». Ne jamais afficher le nom, le téléphone, la ville ou l'adresse d'un client, ni le prix de vente ou la marge : uniquement des références de dossier.

## 2. Partenaire Chine — Proposition de prix (desktop + mobile)

> Crée l'écran « Partenaire Chine — Proposition de prix » en français, même barre latérale que « Partenaire Chine — Tableau de bord », lien Demandes assignées actif. Colonne gauche : référence de la demande, produit demandé, photos, lien soumis, quantité, spécifications. Colonne droite : formulaire « Nouvelle proposition » avec Fournisseur, Quantité cotée, Prix unitaire, Devise (CNY ou USD), Quantité minimale (MOQ), Délai de production en jours, Valable jusqu'au, Référence fournisseur, Notes, Photos et documents, bouton « Envoyer la proposition ». En dessous : propositions déjà envoyées, avec statut Reçue, Retenue, Rejetée ou Expirée. Ne jamais afficher d'information sur le client, ni le prix de vente ou la marge.

## 3. Partenaire Chine — Suivi d'achat (desktop + mobile)

> Crée l'écran « Partenaire Chine — Suivi d'achat » en français, même barre latérale, lien Achats en cours actif. En-tête : numéro d'achat, fournisseur, montant d'achat en CNY, statut. Étapes : À acheter, Paiement fournisseur, Confirmé par le fournisseur, En préparation, Marchandise prête, En attente d'expédition, Expédié. État séparé : Problème signalé. Blocs : articles à acheter (description, quantité, coût unitaire), historique daté des changements, formulaire « Mettre à jour » avec nouveau statut, note, photos ou facture, bouton « Enregistrer la mise à jour » et bouton secondaire « Signaler un problème ». Ne jamais afficher d'information sur le client, ni le prix de vente ou la marge.

## 4. Administration — Fournisseurs (desktop)

> Crée l'écran « Administration — Fournisseurs » en français, même barre latérale que les autres écrans d'administration. Recherche et filtres par type, vérification et statut. Tableau : Nom, Type (Fabricant, Société commerciale, Grossiste, Autre), Ville, Plateforme, Vérification (Non vérifié, En cours, Vérifié, Rejeté), Statut (Actif, Inactif, Bloqué), Actions. Panneau latéral de détail : contacts, lien du profil, produits fournis, notes internes. Bouton principal « Ajouter un fournisseur ».

## 5. Administration — Vérification des paiements (desktop)

> Crée l'écran « Administration — Vérification des paiements » en français. Onglets À vérifier, Validés, Rejetés. Tableau : Numéro, Commande, Client, Objet (Marchandise et frais, ou Transport), Moyen (Mobile Money, Virement bancaire, Espèces), Montant payé en USD ou CDF, Date, Statut. Panneau de détail : preuve de paiement agrandissable, référence de transaction, taux de change figé le jour du paiement, équivalent USD, total de la commande hors transport, déjà payé, reste à payer. Boutons « Valider le paiement » et « Rejeter », avec motif obligatoire en cas de rejet. Message : « Aucun paiement n'est confirmé sans vérification. »

## 6. Administration — Approvisionnement (desktop)

> Crée l'écran « Administration — Approvisionnement » en français. Tableau des achats : Numéro d'achat, Commande, Fournisseur, Partenaire assigné, Montant, Paiement client, Étape, Actions. Panneau de détail : articles, partenaire assigné, décaissements vers le fournisseur (montant, devise, date, justificatif, statut), total décaissé et reste à décaisser. Un achat dont la commande n'est pas entièrement payée est verrouillé, avec le message « Achat bloqué : la marchandise et les frais ne sont pas entièrement payés ». Bouton « Approuver l'achat ».

## 7. Administration — Expéditions (desktop)

> Crée l'écran « Administration — Expéditions » en français. Onglets Expéditions et Groupages (Expéditions actif). Filtres par mode (Aérien, Maritime, Routier, Multimodal) et statut. Tableau : Numéro, Commande, Groupage, Transporteur, Numéro de suivi, Mode, Départ, Arrivée estimée, Statut (Préparation, Enlevée, En transit, Douane, Arrivée, En livraison, Livrée, Incident). Panneau de détail : colis, coût du transport, paiement du transport affiché à part, chronologie des événements, bouton « Ajouter un événement ».

## 8. Administration — Groupage (desktop)

> Crée l'écran « Administration — Groupage » en français : préparation d'un envoi qui regroupe les commandes de plusieurs clients. En-tête : numéro de groupage, mode maritime ou aérien, transporteur, date limite de dépôt, départ et arrivée estimés, statut. Colonne gauche : expéditions prêtes à regrouper, à cocher, avec commande, client, poids et volume. Colonne droite : contenu du groupage, poids total en kg, volume total en m³, coût total du transport, répartition du coût par expédition. Boutons « Ajouter au groupage » et « Clôturer le groupage ».

## 9. Administration — Clients (desktop)

> Crée l'écran « Administration — Clients » en français. Recherche par nom, téléphone ou e-mail, filtres par type (Particulier, Entreprise) et statut (En attente, Actif, Suspendu, Fermé). Tableau : Client, Type, Téléphone, Ville, Commandes, Dernière connexion, Statut. Panneau de détail : coordonnées, entreprise et RCCM, adresses, demandes, commandes, paiements récents. Actions « Suspendre » et « Réactiver ».

## 10. Administration — Utilisateurs et rôles (desktop)

> Crée l'écran « Administration — Utilisateurs et rôles » en français. Onglets Utilisateurs internes et Rôles et permissions. Tableau des utilisateurs : Nom, E-mail, Téléphone, Rôle, Statut, Dernière connexion. Rôles : Super administrateur, Administrateur, Agent commercial, Agent approvisionnement, Agent logistique, Partenaire Chine. Matrice des permissions par module (Produits, Demandes, Devis, Commandes, Paiements, Achats, Expéditions, Utilisateurs) avec cases Voir, Créer, Modifier, Valider. Boutons « Inviter un utilisateur » et « Enregistrer les permissions ».

## 11. Mes paiements (desktop + mobile)

> Crée l'écran « Mes paiements » en français pour l'espace client, même navigation que « Tableau de Bord Client ». Deux cartes bien distinctes. Carte 1 « Marchandise et frais » : total, déjà payé, reste à payer, barre de progression, bouton « Payer ». Carte 2 « Transport international » : « Payé séparément, montant fixé après pesée », statut, aucun ajout au total de la carte 1. Formulaire « Déclarer un paiement » : commande, objet, moyen (Mobile Money, Virement bancaire, Espèces), montant, devise USD ou CDF avec taux du jour, référence, preuve à joindre. Historique : Date, Commande, Objet, Montant, Statut (En vérification, Validé, Rejeté avec motif). Ne jamais demander de numéro de carte bancaire.
