# Décisions métier

| Sujet | Décision |
|---|---|
| Transport international | Payé séparément, une fois le poids ou volume réel connu. L'estimation est affichée hors du total à payer |
| Achat en Chine | Bloqué jusqu'au paiement total de la marchandise et des frais. Un acompte minimum peut être accepté (Administration → Réglages) ; il est désactivé par défaut |
| Frais de service | Pourcentage de la marchandise avec un minimum, fixés dans Administration → Réglages (à zéro au départ : aucune règle). En dessous : motif obligatoire, et envoi réservé à la permission `quotes.discount` (super administrateur) |
| Minimum par commande | Montant de marchandise fixé dans Administration → Réglages (à zéro au départ : aucune règle). En dessous, le panier ne peut pas être envoyé ; un devis demande un motif et la permission `quotes.discount`. Une demande avec un article sans prix passe : le contrôle se fait au devis |
| Mouvements d'argent | Deux personnes : celle qui saisit un paiement ne le confirme pas, celle qui demande un remboursement ne l'approuve pas |
| Prix du devis | Rempli avec le prix vu par le client, modifiable avant l'envoi. En dessous de ce prix : même contrôle que pour les frais de service |
| Gain d'une commande | Argent reçu du client, remboursements déduits, moins les coûts réels. Visible seulement avec la permission `profits.view` (super administrateur) |
| Devises | Devis en USD, paiement en CDF accepté au taux figé le jour du paiement |
| Partenaire Chine | Ne voit pas l'identité du client |
| Source des produits | Fournisseur et lien d'origine masqués au client, sauf pour un lien qu'il a soumis |
| Charte graphique | Celle de Stitch : marine `#142D50` et orange `#F26A38` |
| Groupage | Proposé : un envoi peut regrouper les commandes de plusieurs clients (lot 6) |
| Prix dégressifs | Par variante et par quantité minimale |
| Favoris | Reportés |
| Vérification du téléphone | Par WhatsApp |
| Codes par e-mail | Écrits dans les logs jusqu'à la configuration du serveur SMTP |
| Demande de devis | Compte obligatoire à l'envoi ; catalogue et panier accessibles sans compte |
| Promesses publiques | Pas de taux de frais, de délai de devis ni de dédouanement inclus affichés |
| Compte client | Actif dès l'inscription. E-mail ou téléphone à confirmer avant la première demande de devis, sauf comptes créés avant `auth.contactCheckSince` |

## Choix faits pendant le développement, à confirmer

| Sujet | Choix actuel | Pour changer |
|---|---|---|
| Transport international | Doit être payé avant la remise en RDC | Paramètre `logistics.transport_paid_before_handover` |
| Solde après un acompte | À payer avant de créer l'expédition. L'acompte confirme la commande, qui ne dépend ensuite plus du réglage. Après un remboursement, la totalité est demandée. Un paiement remboursé en entier ne compte plus | Classes `DepositService` et `OrderProgressService` |
| Service WhatsApp | API Cloud de Meta | Classe `Libraries/Messaging/WhatsApp` |
| « Demander une révision » d'un devis | Le devis est refusé, la demande repart en étude et le motif ouvre une conversation | Service `QuoteResponseService` |
| Validité d'un devis | 3 jours par défaut | Paramètre `quotes.validity_days` |
| Numéro d'une facture | Celui de la commande, sans numérotation à part. Le document montre la situation du jour. Règles fiscales et facture normalisée : à vérifier avec le comptable | Service `DocumentService` |
| Mentions légales des PDF | Vides : seules les lignes remplies sont imprimées | Administration → Réglages → Mentions légales |
| Calcul du gain | Versement au fournisseur converti au taux du jour où il est payé ; le reste dû, au taux actuel. Les « frais de livraison » d'une livraison ne sont pas comptés, car le client les voit : saisir le coût réel dans la commande | Service `ProfitService` |
| Coût d'un groupage | Partagé selon le volume ou le poids de chaque expédition | Service `GroupageService` |
| Prix proposé à l'import | Prix fournisseur en USD + 30 %, arrondi aux 0,05 USD supérieurs, hors transport ; une fourchette compte pour son prix le plus haut | Administration → Marge et taux, ou produit par produit |
| Variantes d'un produit importé | Mêmes prix pour toutes | Écran de relecture |
| Photo d'une variante | Reprise de la page du fournisseur si elle est choisie à la relecture ; modifiable par couleur | Écran de relecture, puis fiche du produit |

## En attente

- Identifiants SMTP et WhatsApp, à saisir dans `backend/.env`.
- À saisir dans l'administration : tarifs de fret, coordonnées, instructions de paiement, taux du franc congolais. Le taux du yuan suit le taux du jour (Administration → Marge et taux).
- Hébergement et version de MySQL en production.
