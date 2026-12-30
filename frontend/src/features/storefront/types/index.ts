export interface Category {
  id: number
  parent_id: number | null
  name: string
  slug: string
  description: string | null
  image_url: string | null
  product_count: number
}

export interface ProductCategory {
  id: number
  name: string
  slug: string
}

export interface ProductCard {
  id: number
  name: string
  slug: string
  short_description: string | null
  brand: string | null
  category: ProductCategory | null
  image_url: string | null
  price_from: string | null
  wholesale_price: string | null
  minimum_order_quantity: number | null
  available: boolean
}

export interface PriceTier {
  min_quantity: number
  unit_price: string
}

export interface ProductVariant {
  id: number
  name: string
  sku: string | null
  /** Photo à montrer pour cette variante. */
  image_id: number | null
  /** Options saisies, par exemple { Couleur: 'Noir', Taille: 'M' }. */
  attributes: Record<string, string> | null
  indicative_price: string | null
  minimum_order_quantity: number
  weight_kg: string | null
  price_tiers: PriceTier[]
}

export interface Product {
  id: number
  name: string
  slug: string
  short_description: string | null
  description: string | null
  brand: string | null
  category: ProductCategory | null
  images: { id: number; url: string; alt_text: string | null; is_primary: boolean }[]
  attributes: { name: string; value: string }[]
  variants: ProductVariant[]
  available: boolean
}

export interface Page<T> {
  rows: T[]
  page: number
  perPage: number
  total: number
}

export interface CompanyContact {
  phone: string | null
  whatsapp: string | null
  email: string | null
  address: string | null
}

export type TransportMode = 'air' | 'sea' | 'road' | 'multimodal'

export interface FreightRate {
  transport_mode: TransportMode
  destination: string
  goods_category: string
  unit: 'kg' | 'm3'
}

export interface FreightOption {
  transport_mode: TransportMode
  destination: string
  goods_category: string
  price: string
  days_min: number
  days_max: number
}

export interface FreightInput {
  weight_kg?: string
  volume_m3?: string
  destination: string
  goods_category: string
}

export interface InquiryItemInput {
  product_id?: number
  variant_id?: number
  product_name?: string
  reference_url?: string
  quantity: number
  note?: string
}

export interface InquiryInput {
  message?: string
  preferred_currency: 'USD' | 'CDF'
  items: InquiryItemInput[]
}
