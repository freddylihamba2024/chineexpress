export interface Address {
  id: number
  label: string | null
  recipient_name: string
  recipient_phone: string
  address_line1: string
  address_line2: string | null
  landmark: string | null
  postal_code: string | null
  country_id: number
  province_id: number | null
  province: string | null
  city_id: number | null
  city: string | null
  address_type: string
  is_default: boolean
}

export interface AddressInput {
  label?: string | null
  recipient_name: string
  recipient_phone: string
  address_line1: string
  address_line2?: string | null
  landmark?: string | null
  postal_code?: string | null
  country_id?: number
  province_id?: number
  city_id?: number
  address_type?: string
  is_default?: boolean
}
