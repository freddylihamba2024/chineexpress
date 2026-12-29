import { http } from '@/services/http'
import type { ApiSuccess } from '@/types/api'
import type {
  Category,
  CompanyContact,
  FreightInput,
  FreightOption,
  FreightRate,
  InquiryInput,
  Page,
  Product,
  ProductCard,
} from '../types'

export interface CatalogQuery {
  search?: string | undefined
  category?: string | undefined
  price_min?: string | undefined
  price_max?: string | undefined
  moq_max?: string | undefined
  wholesale?: 1 | undefined
  sort?: string | undefined
  page?: number
  per_page?: number
}

const get = async <T>(url: string): Promise<T> => (await http.get<ApiSuccess<T>>(url)).data.data

export async function searchCatalog(params: CatalogQuery): Promise<Page<ProductCard>> {
  const { data, meta } = (await http.get<ApiSuccess<ProductCard[]>>('/catalog/products', { params })).data
  return { rows: data, page: Number(meta?.page), perPage: Number(meta?.per_page), total: Number(meta?.total) }
}

export const getProduct = (slug: string) => get<Product>(`/catalog/products/${encodeURIComponent(slug)}`)

export const getCategories = () => get<Category[]>('/catalog/categories')

export const getContact = () => get<CompanyContact>('/reference/contact')

export const getFreightRates = () => get<FreightRate[]>('/freight/rates')

export const estimateFreight = async (input: FreightInput): Promise<FreightOption[]> =>
  (await http.post<ApiSuccess<FreightOption[]>>('/freight/estimate', input)).data.data

export const submitInquiry = async (input: InquiryInput): Promise<{ id: number; inquiry_number: string }> =>
  (await http.post<ApiSuccess<{ id: number; inquiry_number: string }>>('/me/inquiries', input)).data.data
