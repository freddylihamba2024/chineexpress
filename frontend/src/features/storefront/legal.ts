export interface LegalSection {
  title: string
  paragraphs?: string[]
  items?: string[]
}

/** À changer à chaque modification des textes ci-dessous. */
export const LEGAL_UPDATED = '30 décembre 2026'

/** Conforme aux décisions métier (docs/business/decisions.md) : les modifier ensemble. */
export const terms: LegalSection[] = [
  {
    title: 'Notre service',
    paragraphs: [
      'Chine Express RDC vous aide à acheter des produits en Chine et à les faire venir en République démocratique du Congo. Nous recevons votre demande, préparons un devis, achetons la marchandise et organisons son transport.',
      'En créant un compte ou en acceptant un devis, vous acceptez ces conditions.',
    ],
  },
  {
    title: 'Votre compte',
    items: [
      'Un compte est nécessaire pour envoyer une demande de devis. Le catalogue et le panier restent accessibles sans compte.',
      'Les informations données doivent être exactes. Vous confirmez votre e-mail ou votre numéro avant votre première demande.',
      'Gardez votre mot de passe secret et prévenez-nous si quelqu’un d’autre utilise votre compte.',
    ],
  },
  {
    title: 'Prix et devis',
    items: [
      'Les prix du catalogue sont indicatifs. Seul le devis confirme le prix de la marchandise et les frais.',
      'Envoyer une demande ne vous engage pas à payer. Vous êtes libre d’accepter ou de refuser le devis.',
      'Un devis est valable jusqu’à la date qui y est indiquée.',
      'La commande est créée quand vous acceptez le devis.',
    ],
  },
  {
    title: 'Paiement',
    items: [
      'Les devis sont établis en dollars américains. Un paiement en francs congolais est converti au taux du jour du paiement.',
      'Payez uniquement avec les moyens affichés dans votre compte au moment de payer.',
      'Un paiement compte une fois vérifié par notre équipe.',
      'L’achat en Chine commence après le paiement complet de la marchandise et des frais. Si un acompte vous est proposé, l’achat commence dès sa validation et le solde est à payer avant l’expédition.',
    ],
  },
  {
    title: 'Transport et livraison',
    items: [
      'Le transport international n’est pas compris dans le prix de la marchandise. Il est calculé selon le poids ou le volume réel, puis payé séparément.',
      'Les montants du calculateur de fret sont des estimations.',
      'Les délais annoncés sont indicatifs : la douane, le transporteur ou le fournisseur peuvent les modifier.',
      'La marchandise est remise une fois les montants dus réglés, sauf accord de notre part.',
    ],
  },
  {
    title: 'Produits interdits',
    paragraphs: [
      'Nous refusons les produits interdits par la loi en Chine ou en RDC, les contrefaçons et les marchandises que les transporteurs n’acceptent pas.',
    ],
  },
  {
    title: 'Annulation et remboursement',
    items: [
      'Vous pouvez annuler une commande depuis votre compte tant qu’aucun paiement n’a été déclaré.',
      'Après un paiement, écrivez-nous. Nous étudions l’annulation selon l’avancement de l’achat et du transport.',
      'Si un remboursement est accordé, son montant et son motif vous sont communiqués.',
    ],
  },
  {
    title: 'Problème à la réception',
    paragraphs: [
      'Vérifiez votre marchandise à la réception. En cas d’article manquant, abîmé ou différent du devis, écrivez-nous au plus vite depuis votre compte, avec des photos. Nous cherchons une solution avec le fournisseur ou le transporteur.',
    ],
  },
  {
    title: 'Droit applicable',
    paragraphs: [
      'Ces conditions suivent le droit de la République démocratique du Congo. En cas de désaccord, nous cherchons d’abord une solution amiable avec vous.',
      'Nous pouvons modifier ces conditions. Celles en vigueur le jour où vous acceptez un devis s’appliquent à votre commande.',
    ],
  },
]

export const privacy: LegalSection[] = [
  {
    title: 'Les informations que nous gardons',
    items: [
      'Votre compte : prénom, nom, numéro WhatsApp, e-mail et entreprise si vous les donnez. Votre mot de passe est protégé : notre équipe ne peut pas le lire.',
      'Vos adresses de livraison.',
      'Vos demandes, devis, commandes, messages et fichiers envoyés.',
      'Vos paiements : montant, moyen utilisé, référence et preuve. Nous ne demandons jamais votre code PIN ni votre code Mobile Money.',
      'Des informations de sécurité : adresse IP, type de navigateur et actions importantes sur le compte.',
    ],
  },
  {
    title: 'Pourquoi nous les utilisons',
    items: [
      'Préparer vos devis, acheter, transporter et livrer vos produits.',
      'Vérifier vos paiements et tenir notre comptabilité.',
      'Vous envoyer vos codes, vos reçus et les nouvelles de votre commande.',
      'Protéger votre compte et empêcher la fraude.',
    ],
  },
  {
    title: 'Avec qui nous les partageons',
    paragraphs: ['Nous ne vendons pas vos informations. Elles sont transmises seulement si le service le demande :'],
    items: [
      'aux transporteurs et livreurs, pour vous remettre votre marchandise ;',
      'à nos prestataires techniques : hébergement, envoi d’e-mails et messages WhatsApp ;',
      'aux autorités, si la loi l’exige.',
    ],
  },
  {
    title: 'Nos partenaires en Chine',
    paragraphs: ['Notre outil ne leur montre pas votre identité. Ils voient seulement les produits à trouver ou à acheter.'],
  },
  {
    title: 'Sur votre appareil',
    paragraphs: [
      'Le site utilise un cookie pour vous garder connecté et enregistre votre panier dans votre navigateur. Il n’utilise pas de cookie publicitaire.',
    ],
  },
  {
    title: 'Combien de temps',
    paragraphs: [
      'Nous gardons vos informations tant que votre compte est ouvert. Les documents de commande et de paiement sont ensuite conservés pendant la durée demandée par la loi.',
    ],
  },
  {
    title: 'Vos droits',
    paragraphs: [
      'Vous pouvez consulter et corriger vos informations dans « Mon profil ». Vous pouvez aussi nous demander une copie de vos informations ou la fermeture de votre compte.',
    ],
  },
  {
    title: 'Extension Chrome « Chine Express Import »',
    paragraphs: [
      'Cette extension est réservée à notre équipe. Au clic sur son icône, elle lit la fiche produit ouverte : titre, photos, prix, caractéristiques et nom du fournisseur. Ces informations sont envoyées à Chine Express RDC quand l’utilisateur importe le produit ; les prix le sont dès l’ouverture, pour calculer le prix de vente.',
      'Elle utilise la session déjà ouverte sur notre site. Elle ne lit pas l’historique de navigation, n’enregistre aucun mot de passe et ne vend ni ne partage aucune donnée.',
    ],
  },
]
