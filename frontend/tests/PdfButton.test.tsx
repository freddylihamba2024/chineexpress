import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { AxiosError } from 'axios'
import { beforeEach, expect, it, vi } from 'vitest'
import { PdfButton } from '@/components/shared/PdfButton'
import { http } from '@/services/http'
import { saveBlob } from '@/utils/download'

vi.mock('@/utils/download', () => ({ saveBlob: vi.fn() }))

beforeEach(() => {
  render(<QueryClientProvider client={new QueryClient()}><PdfButton url="/me/orders/1/pdf" name="facture-CMD-1">Télécharger</PdfButton></QueryClientProvider>)
})

it('enregistre le PDF sous le nom du document', async () => {
  const pdf = new Blob(['%PDF-'])
  http.defaults.adapter = async (config) => ({ data: pdf, status: 200, statusText: '', headers: {}, config })
  fireEvent.click(screen.getByRole('button', { name: 'Télécharger' }))
  await waitFor(() => expect(saveBlob).toHaveBeenCalledWith(pdf, 'facture-CMD-1.pdf'))
})

it('affiche le motif du refus, même reçu sous forme de fichier', async () => {
  const data = new Blob([JSON.stringify({ error: { code: 'conflict', message: 'Cette commande est annulée.' } })])
  http.defaults.adapter = async (config) => {
    throw new AxiosError('échec', undefined, config, undefined, { status: 409, statusText: '', headers: {}, config, data })
  }
  fireEvent.click(screen.getByRole('button', { name: 'Télécharger' }))
  expect(await screen.findByRole('alert')).toHaveTextContent('Cette commande est annulée.')
})
