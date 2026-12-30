export type AccountType = 'individual' | 'business' | 'staff'

export interface CurrentUser {
  id: number
  first_name: string
  last_name: string
  email: string | null
  phone: string
  email_verified: boolean
  phone_verified: boolean
  /** E-mail ou téléphone à confirmer avant une demande de devis. */
  needs_contact: boolean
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
