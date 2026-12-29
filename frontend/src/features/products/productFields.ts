import type { Field } from '@/components/workspace/RecordForm'

export const identityFields = (categories: { id: number; name: string }[]): Field[] => [
  { name: 'name', label: 'Nom du produit', required: true, wide: true },
  { name: 'category_id', label: 'Catégorie', type: 'select', options: categories.map(({ id, name }) => [String(id), name]) },
  { name: 'brand', label: 'Marque' },
  { name: 'sku', label: 'Référence interne' },
  { name: 'short_description', label: 'Résumé' },
  { name: 'description', label: 'Description', type: 'textarea' },
]

export const variantFields: Field[] = [
  { name: 'name', label: 'Nom', required: true },
  { name: 'sku', label: 'Référence' },
  { name: 'indicative_price', label: 'Prix indicatif (USD)', type: 'amount' },
  { name: 'minimum_order_quantity', label: 'Minimum de commande', type: 'integer' },
  { name: 'weight_kg', label: 'Poids par pièce (kg)', type: 'amount' },
  { name: 'is_active', label: 'Disponible à la vente', type: 'checkbox' },
]
