export interface SupplierRow {
  id: number
  name: string
  city: string | null
  supplier_type: string
  verification_status: string
  platform: string | null
  status: string
  created_at: string
}

export interface SupplierProduct {
  id: number
  product_id: number
  product_name: string
  supplier_product_url: string | null
  supplier_sku: string | null
  current_unit_price: string | null
  currency_code: string | null
  moq: number
  lead_time_days: number | null
  is_preferred: boolean
  status: string
}

export interface Supplier extends SupplierRow {
  country_id: number
  country: string
  profile_url: string | null
  website_url: string | null
  external_supplier_id: string | null
  notes: string | null
  contacts: object[]
  products: SupplierProduct[]
}
