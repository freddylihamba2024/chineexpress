export type ImportStatus = 'queued' | 'processing' | 'needs_review' | 'completed' | 'failed'

export interface SourceTier {
  min_quantity: number | null
  price: string | number
  currency: string | null
}

/** Page du fournisseur lue par l'extension ; vide pour un simple lien collé. */
export interface CapturedPage {
  title?: string
  /** Présent pour une ligne de fichier CSV. */
  origin?: 'csv' | null
  category_id?: string | number | null
  description?: string | null
  supplier?: string | null
  weight?: string | null
  weight_kg?: string | null
  minimum_order_quantity?: number | null
  images?: { url: string }[]
  tiers?: SourceTier[]
  options?: { name: string; value: string; image_url: string | null }[]
  attributes?: { name: string; value: string }[]
}

export interface ProductImport {
  id: number
  source_url: string
  platform: string | null
  status: ImportStatus
  extracted: CapturedPage | null
  error_message: string | null
  product_id: number | null
  product_name: string | null
  requested_by: string | null
  created_at: string
  completed_at: string | null
}

export interface CategoryMargin {
  category_id: number
  margin_percent: string
}

export interface Pricing {
  margin_percent: string
  /** Catégories qui n'ont pas la marge générale. */
  categories: CategoryMargin[]
  rounding: string
  /** Yuans pour 1 USD ; null tant qu'aucun taux n'est enregistré. */
  cny_rate: string | null
  cny_rate_at: string | null
  cny_source: string | null
  /** Le taux du yuan suit le taux du jour. */
  auto_rate: boolean
  tiers: { min_quantity: number; price: string; currency: string | null; cost_usd: string | null; unit_price: string | null }[]
}

export interface ConfirmInput {
  name: string
  category_id: string
  brand: string
  short_description: string
  description: string
  weight_kg: string
  minimum_order_quantity?: string
  publish: boolean
  images: { url: string }[]
  variants: { name: string; image_url?: string }[]
  tiers: { min_quantity: string; unit_price: string }[]
  attributes: { name: string; value: string }[]
}

export type ProductStatus = 'draft' | 'pending_review' | 'published' | 'rejected' | 'archived'

export interface AdminProductRow {
  id: number
  name: string
  slug: string
  image_url: string | null
  category: { id: number; name: string } | null
  price_from: string | null
  minimum_order_quantity: number | null
  status: ProductStatus
  updated_at: string
}

export interface Variant {
  id: number
  name: string
  image_id: number | null
  sku: string | null
  attributes: Record<string, string> | null
  indicative_price: string | null
  minimum_order_quantity: number
  weight_kg: string | null
  is_active: boolean
  price_tiers: { min_quantity: number; unit_price: string }[]
}

export interface Photo {
  id: number
  url: string
  alt_text: string | null
  sort_order: number
  is_primary: boolean
}

export interface AdminProduct {
  id: number
  name: string
  slug: string
  sku: string | null
  brand: string | null
  short_description: string | null
  description: string | null
  category: { id: number; name: string } | null
  status: ProductStatus
  images: Photo[]
  attributes: { name: string; value: string }[]
  variants: Variant[]
  sources: { id: number; platform: string; source_url: string; source_title: string | null; source_price: string | null; source_currency: string | null }[]
  suppliers: { id: number; supplier_id: number; supplier_name: string; current_unit_price: string | null; currency_code: string | null; moq: number }[] | null
}

export interface AdminCategory {
  id: number
  parent_id: number | null
  name: string
  slug: string
  description: string | null
  image_url: string | null
  product_count: number
  sort_order: number
  status: string
}
