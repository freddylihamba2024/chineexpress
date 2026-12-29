export type AccountType = 'individual' | 'business' | 'staff'

export interface CurrentUser {
  id: number
  first_name: string
  last_name: string
  email: string | null
  phone: string
  phone_verified: boolean
  account_type: AccountType
  company_name: string | null
  roles: string[]
  permissions: string[]
}

export interface Session {
  access_token: string
  expires_in: number
  user: CurrentUser
}
