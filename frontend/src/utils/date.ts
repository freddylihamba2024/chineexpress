const day = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' })
const minute = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' })

/** L'API envoie des dates UTC (« 2026-12-28 15:00:00 ») ; elles sont affichées à l'heure de l'appareil. */
const parse = (utc: string) => new Date(`${utc.replace(' ', 'T')}Z`)

export const formatDate = (utc: string) => day.format(parse(utc))
export const formatDateTime = (utc: string) => minute.format(parse(utc))

/** Vrai si cette date de l'API est déjà passée. */
export const isPast = (utc: string) => parse(utc).getTime() < Date.now()

/** Date du jour de l'appareil, au format d'un champ date. */
export function today(): string {
  const now = new Date()
  return [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((part) => String(part).padStart(2, '0')).join('-')
}
