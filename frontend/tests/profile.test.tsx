import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { beforeEach, expect, it, vi } from 'vitest'
import { sendPhoneCode, updateIdentity, verifyPhone } from '@/features/auth/api/profile'
import { IdentityForm } from '@/features/auth/components/IdentityForm'
import { PhoneCard } from '@/features/auth/components/PhoneCard'
import { sessionKey } from '@/features/auth/hooks/useSession'
import type { CurrentUser } from '@/features/auth/types'
import { targetUrl } from '@/features/notifications/target'

vi.mock('@/features/auth/api/profile')

const user: CurrentUser = {
  id: 1, first_name: 'Test', last_name: 'Client', email: null, email_verified: false, phone: '+243', phone_verified: false, needs_contact: false, account_type: 'individual', company_name: null,
  roles: ['CUSTOMER'], permissions: [],
}
let client: QueryClient

beforeEach(() => {
  vi.resetAllMocks()
  client = new QueryClient()
})

it('confirme l’enregistrement et met à jour la session', async () => {
  vi.mocked(updateIdentity).mockResolvedValue({ ...user, first_name: 'Nouveau' })
  render(<QueryClientProvider client={client}><IdentityForm user={user} /></QueryClientProvider>)
  fireEvent.change(screen.getByLabelText('Prénom'), { target: { value: 'Nouveau' } })
  fireEvent.click(screen.getByRole('button', { name: 'Enregistrer' }))
  expect(await screen.findByText('Informations enregistrées.')).toBeInTheDocument()
  expect(client.getQueryData<CurrentUser>(sessionKey)?.first_name).toBe('Nouveau')
})

it('vérifie le téléphone avec le code reçu', async () => {
  vi.mocked(verifyPhone).mockResolvedValue({ ...user, phone_verified: true })
  render(<QueryClientProvider client={client}><PhoneCard user={user} /></QueryClientProvider>)
  fireEvent.click(screen.getByRole('button', { name: 'Recevoir un code sur WhatsApp' }))
  fireEvent.change(await screen.findByLabelText('Code à 6 chiffres'), { target: { value: '123456' } })
  fireEvent.click(screen.getByRole('button', { name: 'Vérifier' }))
  await vi.waitFor(() => expect(client.getQueryData<CurrentUser>(sessionKey)?.phone_verified).toBe(true))
  expect(sendPhoneCode).toHaveBeenCalledOnce()
  expect(verifyPhone).toHaveBeenCalledWith('123456')
})

it('ouvre le dossier d’une notification, et rien pour une annonce', () => {
  expect(targetUrl({ type: 'payment', id: 5 }, '/compte')).toBe('/compte/paiements/5')
  expect(targetUrl({ type: 'purchase', id: 5 }, '/partenaire')).toBe('/partenaire/achats/5')
  // Le partenaire n'a pas d'écran de paiement.
  expect(targetUrl({ type: 'payment', id: 5 }, '/partenaire')).toBeNull()
  expect(targetUrl(null, '/admin')).toBeNull()
  expect(targetUrl({ type: 'inconnu', id: 5 }, '/admin')).toBeNull()
})
