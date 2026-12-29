import type { CartLine } from '@/store/cart'
import type { InquiryItemInput } from './types'

export function toInquiryItem(line: CartLine): InquiryItemInput {
  if (line.kind === 'product') {
    return {
      product_id: line.productId,
      ...(line.variantId !== null && { variant_id: line.variantId }),
      quantity: line.quantity,
    }
  }

  return {
    product_name: line.name,
    ...(line.referenceUrl && { reference_url: line.referenceUrl }),
    ...(line.note && { note: line.note }),
    quantity: line.quantity,
  }
}

/**
 * Ville et budget vont dans le message, lu par l'équipe seulement.
 * La note d'un article est visible par le partenaire en Chine.
 */
export function inquiryMessage({ city, budget, message }: { city: string; budget: string; message: string }): string {
  return [city && `Ville de livraison : ${city}`, budget && `Budget : ${budget}`, message].filter(Boolean).join('\n')
}

/** Erreurs « items.2.quantity » de l'API, avec le nom de l'article concerné. */
export function itemErrors(fields: Record<string, string>, lines: CartLine[]): string[] {
  return Object.entries(fields).map(([field, message]) => {
    const index = /^items\.(\d+)\./.exec(field)?.[1]
    const name = index === undefined ? undefined : lines[Number(index)]?.name
    return name ? `${name} : ${message}` : message
  })
}
