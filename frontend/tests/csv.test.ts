import { expect, it } from 'vitest'
import { decode, errorsCsv, parseCells, readCsv, TEMPLATE, type CsvFile } from '@/features/products/csv'
import { publishUrl, readSelection } from '@/features/products/selection'

const categories = [{ id: 4, name: 'Énergie' }]
const read = (text: string, separator = '') => readCsv(text, separator, categories, null) as CsvFile

it('accepte son propre modèle', () => {
  const [row] = read(TEMPLATE).rows
  expect(row).toMatchObject({ line: 2, name: 'Kit solaire 200 W', price: '680.00', currency: 'CNY', minimum: '5', weight: '8.5', category: { id: 4 }, errors: [] })
})

it('respecte les guillemets et les numéros de ligne du tableur', () => {
  expect(parseCells('a;"b ""x""; c"\r\n"deux\nlignes";d\n\ne;f', ';')).toEqual([
    { line: 1, cells: ['a', 'b "x"; c'] },
    { line: 2, cells: ['deux\nlignes', 'd'] },
    { line: 5, cells: ['e', 'f'] },
  ])
})

it('explique chaque ligne refusée', () => {
  const { rows } = read('\uFEFFNom,Lien,Prix,Catégorie,Poids kg\nLampe,https://a.com/1,,ENERGIE,NC\nKit,https://a.com/1,"1 120,50",Mode,2\n,ftp://x,5,,')
  expect(rows.map(({ errors }) => errors)).toEqual([
    ['Prix du fournisseur manquant', 'Poids invalide : « NC »'],
    ['Lien déjà présent plus haut dans le fichier', 'Catégorie inconnue : « Mode »'],
    ['Nom manquant', 'Lien du fournisseur invalide'],
  ])
  expect(rows[0]!.category?.id).toBe(4)
  expect(rows[1]!.price).toBe('1120.50')
})

it('refuse un fichier illisible', () => {
  expect(readCsv('nom;prix\nLampe;5', '', categories, null)).toContain('lien')
  expect(readCsv('nom;lien;prix\n', '', categories, null)).toBe('Ce fichier ne contient aucun produit.')
  expect(readCsv(`nom;lien;prix\n${'a;b;1\n'.repeat(201)}`, '', categories, null)).toContain('200 au plus')
})

it('lit un fichier enregistré par Excel sous Windows', () => {
  expect(decode(new Uint8Array([0xc9, 0x6e]).buffer)).toBe('Én')
})

it('rend les lignes à corriger dans un fichier relisible', () => {
  const file = read('nom;lien;prix\n"A; B";https://a.com;')
  const text = errorsCsv(file, [{ cells: file.rows[0]!.cells, reason: 'Prix manquant' }])
  expect(text).toBe('nom;lien;prix;erreur\n"A; B";https://a.com;;Prix manquant')
})

it('garde la sélection dans l’adresse', () => {
  expect(readSelection(new URL(publishUrl([3, 8]), 'https://x.test').searchParams.get('produits'))).toEqual([3, 8])
  expect(readSelection('3-a-3-0')).toEqual([3])
})
