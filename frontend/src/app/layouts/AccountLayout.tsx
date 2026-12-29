import { Bell, ClipboardList, CreditCard, FileText, LayoutDashboard, MessageSquare, Package, Settings, UserRound } from 'lucide-react'
import { useEffect, useRef } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router'
import { PageContainer } from '@/components/shared/PageContainer'
import { homeOf } from '@/features/auth/home'
import { useSession } from '@/features/auth/hooks/useSession'
import { useUnreadCount } from '@/hooks/useUnreadCount'
import { cn } from '@/utils/cn'

const customerLinks = [
  { to: '/compte', label: 'Aperçu', icon: LayoutDashboard },
  { to: '/compte/demandes', label: 'Demandes', icon: ClipboardList },
  { to: '/compte/devis', label: 'Devis', icon: FileText },
  { to: '/compte/commandes', label: 'Commandes', icon: Package },
  { to: '/compte/paiements', label: 'Paiements', icon: CreditCard },
  { to: '/compte/messages', label: 'Messages', icon: MessageSquare },
]

/** Communs aux clients et à l'équipe. */
const sharedLinks = [
  { to: '/compte/notifications', label: 'Notifications', icon: Bell },
  { to: '/compte/profil', label: 'Profil', icon: UserRound },
]

export function AccountLayout() {
  const { data: user } = useSession()
  const home = user ? homeOf(user) : '/compte'
  const links = [
    ...(user?.roles.includes('CUSTOMER') ? customerLinks : []),
    ...sharedLinks,
    ...(home === '/compte' ? [] : [{ to: home, label: home === '/admin' ? 'Administration' : 'Espace partenaire', icon: Settings }]),
  ]
  const unread = useUnreadCount()
  const list = useRef<HTMLUListElement>(null)
  const { pathname } = useLocation()

  // Sur mobile, les onglets défilent : garder l'onglet actif visible sans bouger la page.
  useEffect(() => {
    const active = list.current?.querySelector<HTMLElement>('[aria-current=page]')
    if (list.current && active) list.current.scrollLeft = active.offsetLeft - (list.current.clientWidth - active.offsetWidth) / 2
  }, [pathname, unread])

  return (
    <PageContainer className="grid items-start gap-gutter-xl py-gutter-xl md:py-gutter-2xl lg:grid-cols-[240px_1fr]">
      <nav aria-label="Mon compte" className="min-w-0 rounded-md border border-border-subtle bg-pure-white p-gutter-sm">
        <ul ref={list} className="relative flex gap-gutter-xs overflow-x-auto lg:flex-col">
          {links.map(({ to, label, icon: Icon }) => (
            <li key={to} className="shrink-0">
              <NavLink
                to={to}
                end={to === '/compte'}
                className={({ isActive }) =>
                  cn(
                    'flex min-h-11 items-center gap-gutter-sm rounded px-gutter-md text-body-md text-dark-text hover:bg-soft-gray',
                    'focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset',
                    isActive && 'bg-primary-navy font-semibold text-on-primary-navy hover:bg-primary-navy',
                  )
                }
              >
                <Icon className="hidden size-4 sm:block" aria-hidden="true" />
                {label}
                {to === '/compte/notifications' && unread > 0 && (
                  <span className="rounded-full bg-express-orange px-gutter-sm text-label-sm text-on-express-orange tabular-nums">
                    {unread}<span className="sr-only"> non lue{unread > 1 && 's'}</span>
                  </span>
                )}
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>
      <div className="min-w-0">
        <Outlet />
      </div>
    </PageContainer>
  )
}
