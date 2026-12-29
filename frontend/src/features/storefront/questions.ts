import type { Question } from './components/Faq'

/** Réponses conformes aux décisions métier (docs/business/decisions.md). */
export const mainQuestions: Question[] = [
  {
    question: 'Les prix affichés incluent-ils le transport vers la RDC ?',
    answer:
      'Non. Les prix du catalogue sont indicatifs. Le transport international est calculé et payé séparément, une fois le poids ou le volume réel connu.',
  },
  {
    question: 'Puis-je commander en petite quantité ?',
    answer:
      'Oui, à partir de la quantité minimale indiquée sur chaque produit. Certains produits ont un prix plus bas à partir d’une certaine quantité.',
  },
  {
    question: 'Envoyer une demande m’engage-t-il à payer ?',
    answer:
      'Non. Vous recevez d’abord un devis avec le prix confirmé et les frais. Vous choisissez ensuite de l’accepter ou de le refuser.',
  },
]

export const otherQuestions: Question[] = [
  {
    question: 'Puis-je demander un produit absent du catalogue ?',
    answer:
      'Oui. Depuis la page Grossistes, décrivez le produit ou collez son lien Alibaba, 1688 ou autre. Il est ajouté à votre panier avec vos autres articles.',
  },
  {
    question: 'Quand la marchandise est-elle achetée en Chine ?',
    answer: 'Après le paiement complet de la marchandise et des frais indiqués dans le devis accepté.',
  },
  {
    question: 'Puis-je payer en francs congolais ?',
    answer: 'Oui. Le devis est établi en dollars, et un paiement en francs congolais est converti au taux du jour du paiement.',
  },
  {
    question: 'Faut-il un compte ?',
    answer:
      'Pas pour consulter le catalogue ni remplir votre panier. Un compte est demandé à l’envoi, pour vous transmettre le devis.',
  },
]
