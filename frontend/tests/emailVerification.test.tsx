import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { sendEmailCode, verifyEmail } from '@/features/auth/api/profile'
import { GuestOnly } from '@/features/auth/components/guards'
import { sessionKey } from '@/features/auth/hooks/useSession'
import { VerifyEmailPage } from '@/features/auth/pages/VerifyEmailPage'
import type { CurrentUser } from '@/features/auth/types'
import { SendInquiryPage } from '@/features/storefront/pages/SendInquiryPage'
import { ApiError } from '@/services/apiError'
import { addCustom, clearCart, getCart } from '@/store/cart'

vi.mock('@/features/auth/api/profile')
vi.mock('@/features/storefront/api/storefront')

const user: CurrentUser = {
  id: 1, first_name: 'Test', last_name: 'Client', email: 'client@example.com', email_verified: false, phone: '+243', phone_verified: false, needs_contact: true,
  account_type: 'individual', company_name: null, roles: ['CUSTOMER'], permissions: [],
}

function renderAt(path: string, session: CurrentUser, from?: string) {
  const client = new QueryClient()
  client.setQueryData(sessionKey, session)
  render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[{ pathname: path, state: from ? { from } : null }]}>
        <Routes>
          <Route element={<GuestOnly />}>
            <Route path="/inscription" element={<p>Inscription</p>} />
            <Route path="/connexion" element={<p>Connexion</p>} />
          </Route>
          <Route path="/verification" element={<VerifyEmailPage />} />
          <Route path="/panier/envoyer" element={<SendInquiryPage />} />
          <Route path="/compte" element={<p>Mon compte</p>} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  vi.resetAllMocks()
  clearCart()
})

it('demande le code après l’inscription, puis revient à la page voulue', async () => {
  addCustom({ name: 'Sac', referenceUrl: null, note: null, quantity: 3 })
  vi.mocked(verifyEmail).mockResolvedValue({ ...user, email_verified: true, needs_contact: false })
  renderAt('/inscription', user, '/panier/envoyer')
  fireEvent.change(screen.getByLabelText('Code à 6 chiffres'), { target: { value: '123456' } })
  fireEvent.click(screen.getByRole('button', { name: 'Vérifier' }))
  expect(await screen.findByRole('button', { name: 'Envoyer ma demande' })).toBeInTheDocument()
  expect(verifyEmail).toHaveBeenCalledWith('123456')
})

it('permet de remettre la vérification à plus tard', async () => {
  renderAt('/inscription', user)
  fireEvent.click(screen.getByRole('link', { name: 'Plus tard' }))
  expect(await screen.findByText('Mon compte')).toBeInTheDocument()
})

it('ne demande rien à la connexion ni sans e-mail', () => {
  renderAt('/connexion', user)
  renderAt('/inscription', { ...user, email: null })
  expect(screen.getAllByText('Mon compte')).toHaveLength(2)
})

it('affiche un code refusé et renvoie un code', async () => {
  vi.mocked(verifyEmail).mockRejectedValue(new ApiError({ status: 422, code: 'validation_failed', message: 'Invalide.', fields: { code: 'Code incorrect ou expiré.' } }))
  renderAt('/verification', user)
  fireEvent.change(screen.getByLabelText('Code à 6 chiffres'), { target: { value: '000000' } })
  fireEvent.click(screen.getByRole('button', { name: 'Vérifier' }))
  expect(await screen.findByText('Code incorrect ou expiré.')).toBeInTheDocument()
  fireEvent.click(screen.getByRole('button', { name: 'Renvoyer le code' }))
  expect(await screen.findByText(/Un nouveau code est envoyé/)).toBeInTheDocument()
  expect(sendEmailCode).toHaveBeenCalledOnce()
})

it('bloque l’envoi d’une demande sans contact confirmé et garde le panier', () => {
  addCustom({ name: 'Sac', referenceUrl: null, note: null, quantity: 3 })
  renderAt('/panier/envoyer', user)
  expect(screen.getByText('Confirmez votre e-mail ou votre numéro')).toBeInTheDocument()
  expect(screen.queryByRole('button', { name: 'Envoyer ma demande' })).not.toBeInTheDocument()
  expect(getCart()).toHaveLength(1)
})
