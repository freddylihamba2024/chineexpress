import { fireEvent, render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { expect, it, vi } from 'vitest'
import { CatalogFilterPanel } from '@/features/storefront/components/CatalogFilterPanel'
import { ActiveFilters } from '@/features/storefront/components/CatalogToolbar'
import { useCatalogFilters } from '@/features/storefront/hooks/useCatalogFilters'

function Harness() {
  const filters = useCatalogFilters()
  return <><CatalogFilterPanel filters={filters} categories={[]} /><ActiveFilters filters={filters} categories={[]} /></>
}

function open(url: string) {
  const router = createMemoryRouter([{ path: '/catalogue', element: <Harness /> }], { initialEntries: [url] })
  render(<RouterProvider router={router} />)
  return () => new URLSearchParams(router.state.location.search)
}

it('remet dans l’ordre un prix minimum plus grand que le maximum', async () => {
  const params = open('/catalogue')
  fireEvent.change(screen.getByLabelText('Prix minimum en USD'), { target: { value: '50' } })
  fireEvent.change(screen.getByLabelText('Prix maximum en USD'), { target: { value: '9,5' } })
  fireEvent.click(screen.getByRole('button', { name: 'OK' }))
  await vi.waitFor(() => expect(params().get('prix_min')).toBe('9.5'))
  expect(params().get('prix_max')).toBe('50')
})

it('« Tout effacer » garde la recherche et le tri, et revient à la première page', async () => {
  const params = open('/catalogue?q=casque&tri=price_asc&gros=1&minimum=5&page=3')
  fireEvent.click(screen.getByRole('link', { name: 'Tout effacer' }))
  await vi.waitFor(() => expect(params().toString()).toBe('q=casque&tri=price_asc'))
})
