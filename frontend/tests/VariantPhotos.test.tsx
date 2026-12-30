import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { expect, it, vi } from 'vitest'
import { VariantPhotos } from '@/features/products/components/VariantPhotos'
import type { AdminProduct } from '@/features/products/types'
import { put } from '@/services/request'

vi.mock('@/services/request')

it('enregistre la photo d’une couleur pour toutes ses tailles', async () => {
  vi.mocked(put).mockResolvedValue(undefined)
  const variant = (id: number, name: string, image_id: number | null) => ({ id, name, image_id, attributes: null })
  const product = {
    id: 7,
    images: [{ id: 21, url: '/media/a.png' }, { id: 22, url: '/media/b.png' }],
    variants: [variant(1, 'Noir / M', 21), variant(2, 'Noir / L', 22), variant(3, 'Rouge / M', null), variant(4, 'Rouge / L', null)],
  } as unknown as AdminProduct
  render(<QueryClientProvider client={new QueryClient()}><VariantPhotos product={product} /></QueryClientProvider>)

  expect(screen.getByLabelText('Noir')).toHaveDisplayValue('Plusieurs photos')
  fireEvent.change(screen.getByLabelText('Rouge'), { target: { value: '22' } })
  await waitFor(() => expect(put).toHaveBeenCalledWith('/admin/products/7/variant-image', { variants: [{ id: 3 }, { id: 4 }], image_id: 22 }))
})
