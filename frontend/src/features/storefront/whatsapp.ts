/** Lien vers une conversation WhatsApp ; sans numéro, le visiteur choisit son contact. */
export function whatsappUrl(phone: string | null, text: string): string {
  const number = (phone ?? '').replace(/\D/g, '').replace(/^00/, '')
  return `https://wa.me/${number}?text=${encodeURIComponent(text)}`
}
