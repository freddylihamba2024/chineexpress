import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { beforeEach, expect, it, vi } from 'vitest'
import { getHealth } from '@/features/system/api/getHealth'
import { StatusPage } from '@/features/system/pages/StatusPage'

vi.mock('@/features/system/api/getHealth')

function renderPage() {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <MemoryRouter>
        <StatusPage />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeEach(() => {
  vi.mocked(getHealth).mockReset()
})

it('affiche l’API et la base opérationnelles', async () => {
  vi.mocked(getHealth).mockResolvedValue({ status: 'ok', database: 'up' })
  renderPage()
  expect(await screen.findAllByText('Opérationnel')).toHaveLength(2)
})

it('distingue une base coupée d’une API coupée', async () => {
  vi.mocked(getHealth).mockResolvedValue({ status: 'degraded', database: 'down' })
  renderPage()
  expect(await screen.findByText('Indisponible')).toBeInTheDocument()
  expect(screen.getByText('Opérationnel')).toBeInTheDocument()
})

it('signale une API injoignable', async () => {
  vi.mocked(getHealth).mockRejectedValue(new Error('réseau'))
  renderPage()
  expect(await screen.findAllByText('Indisponible')).toHaveLength(2)
})
