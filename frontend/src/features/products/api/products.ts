import { FILE_TIMEOUT, get, getPage, post, put } from '@/services/request'
import type { AdminProduct, ConfirmInput, ImportStatus, Pricing, ProductImport, ProductStatus, SourceTier } from '../types'

export const listImports = (params: { page: number; status?: ImportStatus; origin?: string; search?: string }) => getPage<ProductImport>('/admin/imports', params)
export const getImport = (id: number) => get<ProductImport>(`/admin/imports/${id}`)
/** Une ligne de fichier CSV, enregistrée comme une page lue par l'extension. */
export const captureImport = (page: object) => post<ProductImport>('/admin/imports/capture', page)
export const rejectImport = (id: number, reason: string) => post<ProductImport>(`/admin/imports/${id}/reject`, { reason })
/** Le serveur copie les photos avant de répondre. */
export const confirmImport = (id: number, input: ConfirmInput) => post<AdminProduct>(`/admin/imports/${id}/confirm`, input, FILE_TIMEOUT)

/** Prix proposés, sans rien enregistrer. Sans marge : celle de la catégorie, sinon la marge générale. */
export const suggestPrices = (tiers: SourceTier[], margin?: string, category?: string) => post<Pricing>('/admin/imports/prices', { tiers, margin_percent: margin, category_id: category })

export const changeProductStatus = (id: number, status: ProductStatus) => put<AdminProduct>(`/admin/products/${id}/status`, { status })
export const listCategories = () => get<{ id: number; name: string }[]>('/catalog/categories')

export const savePricing = (input: { margin_percent: string; rounding: string; auto_rate: 0 | 1; categories: { category_id: number; margin_percent: string }[] }) => put('/admin/settings/import-pricing', input)
export const saveYuanRate = (rate: string) => post('/admin/exchange-rates', { quote_currency: 'CNY', rate })
export const refreshYuanRate = () => post('/admin/exchange-rates/refresh')
