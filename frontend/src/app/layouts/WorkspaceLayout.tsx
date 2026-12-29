import { Bell, LogOut, Menu, Store, UserRound } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router'
import { Logo } from '@/components/shared/Logo'
import { Sheet } from '@/components/ui/Sheet'
import { homeOf } from '@/features/auth/home'
import { useLogout, useSession } from '@/features/auth/hooks/useSession'
import { useUnreadCount } from '@/hooks/useUnreadCount'
import { cn } from '@/utils/cn'
import { adminLinks, partnerLinks, type LinkGroup } from './workspaceLinks'

const item = 'flex min-h-11 w-full items-center gap-gutter-md rounded px-gutter-md text-left focus-visible:ring-2 focus-visible:outline-none focus-visible:ring-inset'

function Navigation({ groups, home, dark, onSelect }: { groups: LinkGroup[]; home: string; dark: boolean; onSelect?: () => void }) {
  return (
    <nav aria-label="Menu" className="flex flex-col gap-gutter-md">
      {groups.map(({ title, links }, index) => (
        <div key={title ?? index}>
          {title && <p className={cn('px-gutter-md pb-gutter-xs font-label text-label-sm', dark ? 'text-gold-accent' : 'text-light-on-surface-variant')}>{title}</p>}
          <ul>
            {links.map(({ to, label, icon: Icon }) => (
              <li key={to}>
                <NavLink
                  to={to}
                  end={to === home}
                  {...(onSelect && { onClick: onSelect })}
                  className={({ isActive }) =>
                    cn(
                      item,
                      dark ? 'focus-visible:ring-pure-white pointer-fine:min-h-9' : 'focus-visible:ring-primary-navy',
                      isActive ? 'bg-express-orange font-semibold text-on-express-orange' : dark ? 'hover:bg-primary-navy-hover' : 'hover:bg-soft-gray',
                    )
                  }
                >
                  <Icon className="size-4 shrink-0" aria-hidden="true" />
                  {label}
                </NavLink>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </nav>
  )
}

/** Espace de l'équipe et du partenaire : menu à gauche, ou dans un panneau sur petit écran. */
export function WorkspaceLayout() {
  const { data: user } = useSession()
  const logout = useLogout()
  const unread = useUnreadCount()
  const [menu, setMenu] = useState(false)
  const sidebar = useRef<HTMLElement>(null)
  const { pathname } = useLocation()

  // Le menu est plus haut que certains écrans : la page en cours doit y rester visible.
  useEffect(() => {
    sidebar.current?.querySelector('[aria-current=page]')?.scrollIntoView?.({ block: 'nearest' })
  }, [pathname])

  if (!user) return null

  const home = homeOf(user)
  const subtitle = home === '/admin' ? 'Administration' : 'Espace partenaire Chine'
  const groups = (home === '/admin' ? adminLinks : partnerLinks)
    .map((group) => ({ ...group, links: group.links.filter(({ permission }) => !permission || user.permissions.includes(permission)) }))
    .filter(({ links }) => links.length > 0)

  const account = (dark: boolean) => {
    const style = cn(item, dark ? 'hover:bg-primary-navy-hover focus-visible:ring-pure-white pointer-fine:min-h-9' : 'hover:bg-soft-gray focus-visible:ring-primary-navy')
    return (
      <ul className={cn('mt-gutter-md border-t pt-gutter-md', dark ? 'border-primary-navy-hover' : 'border-border-subtle')}>
        <li><Link to={`${home}/profil`} className={style} onClick={() => setMenu(false)}><UserRound className="size-4" aria-hidden="true" />{user.first_name} {user.last_name}</Link></li>
        <li><Link to="/" className={style}><Store className="size-4" aria-hidden="true" />Voir la boutique</Link></li>
        <li><button type="button" className={style} disabled={logout.isPending} onClick={() => logout.mutate()}><LogOut className="size-4" aria-hidden="true" />Se déconnecter</button></li>
      </ul>
    )
  }

  return (
    <div className="lg:grid lg:min-h-screen lg:grid-cols-[232px_minmax(0,1fr)]">
      <aside ref={sidebar} className="sticky top-0 hidden h-screen flex-col overflow-y-auto bg-primary-navy p-gutter-md text-on-primary-navy lg:flex">
        <Logo inverted />
        <p className="mt-gutter-xs mb-gutter-md px-gutter-xs font-label text-label-md text-gold-accent">{subtitle}</p>
        <Navigation groups={groups} home={home} dark />
        <div className="mt-auto">{account(true)}</div>
      </aside>
      <div className="min-w-0">
        <header className="sticky top-0 z-20 flex min-h-14 items-center gap-gutter-sm bg-primary-navy px-page-margin-mobile text-on-primary-navy lg:justify-end lg:border-b lg:border-border-subtle lg:bg-pure-white lg:px-page-margin lg:text-primary-navy">
          <button type="button" onClick={() => setMenu(true)} className="-ml-2 flex min-h-11 items-center gap-gutter-sm rounded px-gutter-sm focus-visible:ring-2 focus-visible:ring-pure-white focus-visible:outline-none lg:hidden">
            <Menu className="size-5" aria-hidden="true" />
            Menu
          </button>
          <span className="mr-auto truncate font-label text-label-md text-gold-accent lg:hidden">{subtitle}</span>
          <Link
            to={`${home}/notifications`}
            aria-label={unread > 0 ? `Notifications, ${unread} non lues` : 'Notifications'}
            className="relative flex size-11 items-center justify-center rounded focus-visible:ring-2 focus-visible:ring-express-orange focus-visible:outline-none"
          >
            <Bell className="size-5" aria-hidden="true" />
            {unread > 0 && <span className="absolute top-1 right-0.5 min-w-5 rounded-full bg-express-orange px-1 text-center text-label-sm text-on-express-orange tabular-nums" aria-hidden="true">{unread > 99 ? '99+' : unread}</span>}
          </Link>
        </header>
        <main className="mx-auto w-full max-w-7xl px-page-margin-mobile py-gutter-xl md:px-page-margin">
          <Outlet />
        </main>
      </div>
      {menu && (
        <Sheet title="Menu" onClose={() => setMenu(false)}>
          <Navigation groups={groups} home={home} dark={false} onSelect={() => setMenu(false)} />
          {account(false)}
        </Sheet>
      )}
    </div>
  )
}
