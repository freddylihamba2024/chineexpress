import { http } from '@/services/http'
import { get, post, put } from '@/services/request'
import type { CurrentUser } from '../types'

export interface Company {
  company_name: string | null
  rccm_number: string | null
  tax_number: string | null
}

export const updateIdentity = (input: { first_name: string; last_name: string; email: string }) => put<CurrentUser>('/me', input)
export const getCompany = () => get<Company>('/me/company')
export const updateCompany = (input: { company_name: string; rccm_number: string; tax_number: string }) => put<Company>('/me/company', input)
export const verifyEmail = (code: string) => post<CurrentUser>('/me/email/verify', { code })
export const verifyPhone = (code: string) => post<CurrentUser>('/me/phone/verify', { code })

export async function sendEmailCode(): Promise<void> {
  await http.post('/me/email/code')
}

export async function sendPhoneCode(): Promise<void> {
  await http.post('/me/phone/code')
}

export async function changePassword(input: { current_password: string; password: string }): Promise<void> {
  await http.put('/me/password', input)
}
