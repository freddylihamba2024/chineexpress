import { Outlet, ScrollRestoration } from 'react-router'
import { MobileNav } from './MobileNav'
import { StorefrontFooter } from './StorefrontFooter'
import { StorefrontHeader } from './StorefrontHeader'

export function StorefrontLayout() {
  return (
    <div className="flex min-h-screen flex-col">
      <a
        href="#contenu"
        className="sr-only z-50 bg-pure-white p-gutter-md text-primary-navy focus:not-sr-only focus:fixed focus:top-gutter-sm focus:left-gutter-sm"
      >
        Aller au contenu
      </a>
      <StorefrontHeader />
      <main id="contenu" tabIndex={-1} className="flex-1 outline-none">
        <Outlet />
      </main>
      <StorefrontFooter />
      <MobileNav />
      <ScrollRestoration />
    </div>
  )
}
