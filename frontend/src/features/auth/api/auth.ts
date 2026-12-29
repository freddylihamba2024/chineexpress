import { authHttp } from '@/services/authHttp'
import type { ApiSuccess } from '@/types/api'
import type { Session } from '../types'

export interface LoginInput {
  identifier: string
  password: string
}

export interface RegisterInput {
  account_type: 'individual' | 'business'
  first_name: string
  last_name: string
  company_name?: string
  phone: string
  email?: string
  password: string
}

export interface ResetPasswordInput {
  identifier: string
  code: string
  password: string
}

export const login = async (input: LoginInput): Promise<Session> =>
  (await authHttp.post<ApiSuccess<Session>>('/auth/login', input)).data.data

export const register = async (input: RegisterInput): Promise<Session> =>
  (await authHttp.post<ApiSuccess<Session>>('/auth/register', input)).data.data

export const logout = async (): Promise<void> => {
  await authHttp.post('/auth/logout')
}

export const requestPasswordCode = async (identifier: string): Promise<void> => {
  await authHttp.post('/auth/password/forgot', { identifier })
}

export const resetPassword = async (input: ResetPasswordInput): Promise<void> => {
  await authHttp.post('/auth/password/reset', input)
}
