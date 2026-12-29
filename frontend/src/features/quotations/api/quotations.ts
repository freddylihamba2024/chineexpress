import { get, getPage, post, postForm } from '@/services/request'
import type { PrivateFile } from '@/types/api'
import type { Inquiry, InquiryRow, Quote, QuoteRow } from '../types'

export const listInquiries = (page: number) => getPage<InquiryRow>('/me/inquiries', { page })
export const getInquiry = (id: number) => get<Inquiry>(`/me/inquiries/${id}`)
export const cancelInquiry = (id: number) => post<Inquiry>(`/me/inquiries/${id}/cancel`)
export const attachFile = (inquiryId: number, file: File) => postForm<PrivateFile>(`/me/inquiries/${inquiryId}/files`, {}, file)

export const listQuotes = (params: { page?: number; inquiry_id?: number }) => getPage<QuoteRow>('/me/quotes', params)
export const getQuote = (id: number) => get<Quote>(`/me/quotes/${id}`)

export const acceptQuote = (id: number, input: { delivery_address_id: number; note?: string }) =>
  post<{ id: number; order_number: string; total_amount: string }>(`/me/quotes/${id}/accept`, input)

export const rejectQuote = (id: number, input: { reason?: string; wants_revision: boolean }) => post<Quote>(`/me/quotes/${id}/reject`, input)
