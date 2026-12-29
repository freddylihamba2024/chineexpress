import { get } from './request'

export interface Place {
  id: number
  name: string
}

export interface PaymentMethod extends Place {
  code: string
}

export const listProvinces = () => get<Place[]>('/reference/provinces')
export const listCities = (provinceId: number) => get<Place[]>('/reference/cities', { province_id: provinceId })
export const getRates = () => get<{ quote_currency: string; rate: string }[]>('/reference/exchange-rates')
export const getReference = () => get<{ payment_methods: PaymentMethod[]; countries: { id: number; iso2: string }[] }>('/reference')
