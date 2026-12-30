import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { expect, test, vi } from 'vitest'
import { PrivacyPage } from '@/features/storefront/pages/PrivacyPage'
import { TermsPage } from '@/features/storefront/pages/TermsPage'

vi.mock('@/features/storefront/hooks/queries', () => ({ useContact: () => ({ data: { whatsapp: null, email: 'aide@exemple.cd', phone: null, address: null } }) }))

test.each([
  ['Conditions d’utilisation', TermsPage, 'Annulation et remboursement'],
  ['Confidentialité', PrivacyPage, 'Vos droits'],
])('%s : titre, règles et contact disponible', (title, Page, section) => {
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter><Page /></MemoryRouter>
    </QueryClientProvider>,
  )
  expect(screen.getByRole('heading', { level: 1, name: title })).toBeInTheDocument()
  expect(screen.getByRole('heading', { level: 2, name: section })).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'aide@exemple.cd' })).toBeInTheDocument()
  expect(screen.queryByRole('link', { name: 'WhatsApp' })).not.toBeInTheDocument()
})
