import { get, getPage, post, postForm } from '@/services/request'
import type { PrivateFile } from '@/types/api'
import type { Payment, PaymentInput, PaymentInstruction, PaymentRow, PaymentState } from '../types'

export const listPayments = (params: { page?: number; per_page?: number; order_id?: number; status?: PaymentState }) =>
  getPage<PaymentRow>('/me/payments', params)

export const getPayment = (id: number) => get<Payment>(`/me/payments/${id}`)
export const getInstructions = () => get<PaymentInstruction[]>('/me/payment-instructions')
export const declarePayment = (orderId: number, input: PaymentInput, proof: File | null) =>
  postForm<Payment>(`/me/orders/${orderId}/payments`, { ...input }, proof)
export const attachProof = (id: number, file: File) => postForm<PrivateFile>(`/me/payments/${id}/proof`, {}, file)
export const cancelPayment = (id: number) => post<Payment>(`/me/payments/${id}/cancel`)
