import { NavLink, useLocation } from 'react-router'
import { cn } from '@/utils/cn'

const tabs = [
  { to: '/connexion', label: 'Connexion' },
  { to: '/inscription', label: 'Créer un compte' },
]

export function AuthTabs() {
  // Conserve la page demandée avant la connexion.
  const { state } = useLocation()

  return (
    <nav aria-label="Accès au compte" className="mb-gutter-xl grid grid-cols-2 rounded bg-soft-gray p-gutter-xs">
      {tabs.map(({ to, label }) => (
        <NavLink
          key={to}
          to={to}
          state={state}
          replace
          className={({ isActive }) =>
            cn(
              'flex min-h-11 items-center justify-center rounded border border-transparent font-label text-label-md text-light-on-surface-variant',
              'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none',
              isActive && 'border-border-subtle bg-pure-white text-primary-navy',
            )
          }
        >
          {label}
        </NavLink>
      ))}
    </nav>
  )
}
