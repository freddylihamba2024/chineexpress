import { cleanNumber } from './review'

/** Au-delà, l'envoi ligne par ligne serait trop long. */
export const MAX_ROWS = 200

const COLUMNS = ['nom', 'lien', 'prix', 'devise', 'quantite_min', 'poids_kg', 'categorie', 'description', 'photo'] as const
type Column = (typeof COLUMNS)[number]
const REQUIRED: Column[] = ['nom', 'lien', 'prix']

export const TEMPLATE = `${COLUMNS.join(';')}\nKit solaire 200 W;https://detail.1688.com/offer/123456789.html;680,00;CNY;5;8,5;Énergie;Kit complet avec batterie;https://exemple.com/photo.jpg\n`

export interface CsvRow {
  /** Numéro de la ligne dans le fichier, en-tête compris, comme dans un tableur. */
  line: number
  cells: string[]
  name: string
  url: string
  price: string
  currency: string
  minimum: string
  weight: string
  category: { id: number; name: string } | null
  description: string
  photos: string[]
  errors: string[]
}

export interface CsvFile {
  separator: string
  header: string[]
  rows: CsvRow[]
}

/** « Énergie & Solaire » et « energie & solaire » sont la même catégorie. */
const simple = (text: string) => text.normalize('NFD').replace(/\p{M}/gu, '').trim().toLowerCase()

/** Excel enregistre souvent en Windows-1252 : les accents seraient illisibles en UTF-8. */
export function decode(bytes: ArrayBuffer): string {
  try {
    return new TextDecoder('utf-8', { fatal: true }).decode(bytes)
  } catch {
    return new TextDecoder('windows-1252').decode(bytes)
  }
}

/** Cellules de chaque ligne, avec le numéro de ligne ; les guillemets protègent séparateurs et retours à la ligne. */
export function parseCells(text: string, separator: string): { line: number; cells: string[] }[] {
  const records: { line: number; cells: string[] }[] = []
  let cells: string[] = []
  let cell = ''
  let quoted = false
  let line = 1
  let start = 1

  const close = () => {
    cells.push(cell.trim())
    if (cells.some((value) => value !== '')) records.push({ line: start, cells })
    cells = []
    cell = ''
  }

  for (let index = 0; index < text.length; index++) {
    const char = text[index]!
    if (char === '\n') line++
    if (quoted) {
      if (char !== '"') cell += char
      else if (text[index + 1] === '"') {
        cell += '"'
        index++
      } else quoted = false
    } else if (char === '"' && cell.trim() === '') {
      cell = ''
      quoted = true
    } else if (char === separator) {
      cells.push(cell.trim())
      cell = ''
    } else if (char === '\n') {
      close()
      start = line
    } else if (char !== '\r') cell += char
  }
  close()
  return records
}

const isLink = (text: string, https = false) => (https ? /^https:\/\/[^\s/]+\.[^\s/]+/i : /^https?:\/\/[^\s/]+\.[^\s/]+/i).test(text)
const isPositive = (text: string, decimals: number) => new RegExp(`^(?=.*[1-9])\\d{1,7}(\\.\\d{1,${decimals}})?$`).test(text)

/** Lit et contrôle le fichier ; une chaîne est un problème qui empêche toute lecture. */
export function readCsv(content: string, separator: string, categories: { id: number; name: string }[], fallback: { id: number; name: string } | null): CsvFile | string {
  const text = content.replace(/^\uFEFF/, '')
  const firstLine = text.split('\n', 1)[0] ?? ''
  const used = separator || (firstLine.split(';').length >= firstLine.split(',').length ? ';' : ',')
  const [header, ...records] = parseCells(text, used)
  if (!header || records.length === 0) return 'Ce fichier ne contient aucun produit.'

  const names = header.cells.map((name) => simple(name).replace(/[\s-]+/g, '_'))
  const absent = REQUIRED.filter((name) => !names.includes(name))
  if (absent.length > 0) return `Colonnes introuvables : ${absent.join(', ')}. Vérifiez le séparateur, ou partez du modèle.`
  if (records.length > MAX_ROWS) return `${records.length} lignes : ${MAX_ROWS} au plus par fichier.`

  const seen = new Set<string>()
  const rows = records.map(({ line, cells }): CsvRow => {
    const read = (column: Column) => cells[names.indexOf(column)] ?? ''
    const errors: string[] = []
    const name = read('nom')
    const url = read('lien')
    const price = cleanNumber(read('prix'))
    const currency = read('devise').toUpperCase() || 'CNY'
    const minimum = cleanNumber(read('quantite_min'))
    const weight = cleanNumber(read('poids_kg'))
    const wanted = read('categorie')
    const category = wanted === '' ? fallback : (categories.find((item) => simple(item.name) === simple(wanted)) ?? null)
    const photos = read('photo').split('|').map((photo) => photo.trim()).filter(Boolean)

    if (name === '') errors.push('Nom manquant')
    else if (name.length > 200) errors.push('Nom trop long : 200 caractères au plus')
    if (url === '') errors.push('Lien du fournisseur manquant')
    else if (!isLink(url) || url.length > 1500) errors.push('Lien du fournisseur invalide')
    else if (seen.has(url)) errors.push('Lien déjà présent plus haut dans le fichier')
    seen.add(url)
    if (price === '') errors.push('Prix du fournisseur manquant')
    else if (!isPositive(price, 4)) errors.push(`Prix invalide : « ${read('prix')} »`)
    if (currency !== 'CNY' && currency !== 'USD') errors.push(`Devise inconnue : « ${currency} » (CNY ou USD)`)
    if (minimum !== '' && !/^[1-9]\d{0,8}$/.test(minimum)) errors.push(`Quantité minimale invalide : « ${read('quantite_min')} »`)
    if (weight !== '' && !isPositive(weight, 3)) errors.push(`Poids invalide : « ${read('poids_kg')} »`)
    if (wanted !== '' && !category) errors.push(`Catégorie inconnue : « ${wanted} »`)
    if (read('description').length > 20_000) errors.push('Description trop longue')
    if (photos.some((photo) => !isLink(photo, true) || photo.length > 1000)) errors.push('Lien de photo invalide : il doit commencer par https://')

    return { line, cells, name, url, price, currency, minimum, weight, category, description: read('description'), photos, errors }
  })

  return { separator: used, header: header.cells, rows }
}

/** Lignes refusées, à corriger puis à importer de nouveau. */
export function errorsCsv({ header, separator }: CsvFile, rows: { cells: string[]; reason: string }[]): string {
  const quote = (cell: string) => (/["\r\n]/.test(cell) || cell.includes(separator) ? `"${cell.replaceAll('"', '""')}"` : cell)
  return [[...header, 'erreur'], ...rows.map(({ cells, reason }) => [...header.map((_, index) => cells[index] ?? ''), reason])].map((cells) => cells.map(quote).join(separator)).join('\n')
}

/** Le premier caractère indique à Excel que le texte est en UTF-8. */
export function download(name: string, content: string) {
  const url = URL.createObjectURL(new Blob([`\uFEFF${content}`], { type: 'text/csv;charset=utf-8' }))
  const link = Object.assign(document.createElement('a'), { href: url, download: name })
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
