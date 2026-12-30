import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { act, fireEvent, render, screen } from '@testing-library/react'
import { Link, MemoryRouter } from 'react-router'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import { AutoUpdate } from '@/components/shared/AutoUpdate'

const sw = vi.hoisted(() => ({ waiting: false, update: vi.fn(), activate: () => {} }))

vi.mock('virtual:pwa-register/react', () => ({
  useRegisterSW: ({ onNeedReload }: { onNeedReload: () => void }) => {
    sw.activate = onNeedReload
    return { needRefresh: [sw.waiting], updateServiceWorker: sw.update }
  },
}))

const reload = vi.fn()

beforeEach(() => {
  sw.waiting = false
  vi.stubGlobal('location', { reload })
  vi.stubGlobal('navigator', { serviceWorker: { controller: {} } })
})

afterEach(() => {
  vi.unstubAllGlobals()
  vi.clearAllMocks()
})

const show = () =>
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter>
        <AutoUpdate />
        <input aria-label="Nom" />
        <Link to="/autre">Autre page</Link>
      </MemoryRouter>
    </QueryClientProvider>,
  )

test('installe la nouvelle version sans rien demander', () => {
  sw.waiting = true
  show()
  expect(sw.update).toHaveBeenCalledOnce()
  expect(screen.queryByRole('button')).not.toBeInTheDocument()
  act(() => sw.activate())
  expect(reload).toHaveBeenCalledOnce()
})

test('ne recharge rien sans nouvelle version', () => {
  show()
  expect(sw.update).not.toHaveBeenCalled()
  expect(reload).not.toHaveBeenCalled()
})

test('attend le changement de page quand une saisie est en cours', () => {
  show()
  fireEvent.input(screen.getByLabelText('Nom'), { target: { value: 'Awa' } })
  act(() => sw.activate())
  expect(reload).not.toHaveBeenCalled()
  fireEvent.click(screen.getByText('Autre page'))
  expect(reload).toHaveBeenCalledOnce()
})
