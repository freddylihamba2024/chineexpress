import { Outlet, ScrollRestoration } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import { FullLogo, Logo } from '@/components/shared/Logo'

/** Maquettes « Connexion & Inscription », bureau et mobile. */
export function AuthLayout() {
  return (
    <div className="flex min-h-screen flex-col lg:grid lg:grid-cols-12">
      <header className="flex flex-col items-center gap-gutter-sm bg-primary-navy px-page-margin-mobile py-gutter-xl text-on-primary-navy lg:col-span-5 lg:items-start lg:justify-between lg:p-gutter-2xl">
        <Logo inverted className="lg:hidden" />
        <FullLogo className="hidden lg:block" />
        <div className="hidden flex-col items-start gap-gutter-lg lg:flex">
          <Badge tone="warning">Compte particulier et grossiste</Badge>
          <p className="font-headline text-headline-lg text-balance">Commandez depuis la Chine en toute transparence.</p>
          <p className="text-body-md text-primary-navy-container">
            Accédez à vos devis personnalisés, suivez vos expéditions vers Kinshasa et les provinces, et gérez vos achats
            en gros ou au détail.
          </p>
        </div>
        <p className="text-body-sm text-primary-navy-container lg:hidden">Importez plus facilement de la Chine en RDC</p>
      </header>
      <main className="flex flex-1 items-start justify-center px-page-margin-mobile py-gutter-xl lg:col-span-7 lg:items-center lg:p-gutter-2xl">
        <Card className="w-full max-w-md lg:p-gutter-2xl">
          <Outlet />
        </Card>
      </main>
      <ScrollRestoration />
    </div>
  )
}
