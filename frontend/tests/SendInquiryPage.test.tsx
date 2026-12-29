import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { submitInquiry } from '@/features/storefront/api/storefront'
import { SendInquiryPage } from '@/features/storefront/pages/SendInquiryPage'
import { ApiError } from '@/services/apiError'
import { addCustom, clearCart, getCart } from '@/store/cart'

vi.mock('@/features/storefront/api/storefront')

function renderPage() {
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter initialEntries={['/panier/envoyer']}>
        <Routes>
          <Route path="/panier/envoyer" element={<SendInquiryPage />} />
          <Route path="/panier" element={<p>Page panier</p>} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  clearCart()
  vi.mocked(submitInquiry).mockReset()
})

it('affiche le numéro puis vide le panier', async () => {
  addCustom({ name: 'Sac', referenceUrl: null, note: null, quantity: 3 })
  vi.mocked(submitInquiry).mockResolvedValue({ id: 1, inquiry_number: 'DEM-1' })
  renderPage()
  fireEvent.click(screen.getByRole('button', { name: 'Envoyer ma demande' }))
  expect(await screen.findByText('DEM-1')).toBeInTheDocument()
  expect(getCart()).toEqual([])
})

it('garde le panier si l’envoi échoue', async () => {
  addCustom({ name: 'Sac', referenceUrl: null, note: null, quantity: 3 })
  vi.mocked(submitInquiry).mockRejectedValue(new ApiError({ status: null, code: 'network_error', message: 'Connexion impossible.' }))
  renderPage()
  fireEvent.click(screen.getByRole('button', { name: 'Envoyer ma demande' }))
  expect(await screen.findByRole('alert')).toHaveTextContent('Connexion impossible.')
  expect(getCart()).toHaveLength(1)
})

it('renvoie au panier quand il est vide', () => {
  renderPage()
  expect(screen.getByText('Page panier')).toBeInTheDocument()
})
