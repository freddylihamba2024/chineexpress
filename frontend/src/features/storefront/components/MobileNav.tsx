import { CircleHelp, House, LayoutGrid, ShoppingCart, UserRound } from 'lucide-react'
import { NavLink } from 'react-router'
import { useUnreadCount } from '@/hooks/useUnreadCount'
import { useCart } from '@/store/cart'
import { cn } from '@/utils/cn'
import { CountBadge } from './StorefrontHeader'

const links = [
  { to: '/', label: 'Accueil', icon: House },
  { to: '/catalogue', label: 'Catalogue', icon: LayoutGrid },
  { to: '/panier', label: 'Panier', icon: ShoppingCart },
  { to: '/aide', label: 'Aide', icon: CircleHelp },
  { to: '/compte', label: 'Compte', icon: UserRound },
]

export function MobileNav() {
  const count = useCart().length
  const unread = useUnreadCount()

  return (
    <nav
      aria-label="Navigation principale"
      className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-border-subtle bg-pure-white pb-[env(safe-area-inset-bottom)] md:hidden"
    >
      {links.map(({ to, label, icon: Icon }) => (
        <NavLink
          key={to}
          to={to}
          end={to === '/'}
          className={({ isActive }) =>
            cn(
              'flex min-h-14 flex-col items-center justify-center gap-gutter-xs font-label text-label-sm text-light-on-surface-variant',
              'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset',
              isActive && 'text-express-orange-text',
            )
          }
        >
          <span className="relative px-gutter-md">
            <Icon className="size-5" aria-hidden="true" />
            {to === '/panier' && <CountBadge count={count} unit="article" />}
            {to === '/compte' && <CountBadge count={unread} unit="notification" />}
          </span>
          {label}
        </NavLink>
      ))}
    </nav>
  )
}
