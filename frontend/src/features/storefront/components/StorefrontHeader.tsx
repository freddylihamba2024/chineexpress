import { ArrowLeftRight, MessageCircle, Search, ShoppingCart, UserRound } from 'lucide-react'
import { Link, NavLink, useNavigate, useSearchParams } from 'react-router'
import { Logo } from '@/components/shared/Logo'
import { useUnreadCount } from '@/hooks/useUnreadCount'
import { useCart } from '@/store/cart'
import { currencyStore } from '@/store/currency'
import { cn } from '@/utils/cn'
import { useCdfRate } from '@/hooks/useCdfRate'
import { useCategories, useContact } from '../hooks/queries'
import { whatsappUrl } from '../whatsapp'
import { PageContainer } from '@/components/shared/PageContainer'

const focus = 'rounded focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none'

function SearchForm({ className }: { className?: string }) {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const current = params.get('q') ?? ''

  return (
    <form
      role="search"
      action="/catalogue"
      onSubmit={(event) => {
        event.preventDefault()
        const text = String(new FormData(event.currentTarget).get('q')).trim()
        void navigate(text ? `/catalogue?q=${encodeURIComponent(text)}` : '/catalogue')
      }}
      className={cn('flex rounded-full border border-light-outline-variant bg-pure-white transition-colors focus-within:border-express-orange-text hover:border-express-orange-text', className)}
    >
      <input
        key={current}
        type="search"
        name="q"
        defaultValue={current}
        maxLength={100}
        aria-label="Rechercher un produit"
        placeholder="Rechercher un produit"
        className="min-h-11 min-w-0 flex-1 rounded-full bg-transparent pr-gutter-sm pl-gutter-lg text-body-lg text-dark-text placeholder:text-secondary-text focus:outline-none md:text-body-md"
      />
      <button type="submit" aria-label="Rechercher" className="group flex min-h-11 shrink-0 p-1 focus:outline-none">
        <span className="flex items-center gap-gutter-sm rounded-full bg-express-orange px-gutter-lg font-label text-label-lg text-on-express-orange group-hover:opacity-90 group-focus-visible:ring-2 group-focus-visible:ring-primary-navy">
          <Search className="size-4" aria-hidden="true" />
          <span className="hidden lg:inline">Rechercher</span>
        </span>
      </button>
    </form>
  )
}

function CurrencyToggle() {
  const currency = currencyStore.use()
  if (useCdfRate() === null) return null

  const next = currency === 'USD' ? 'CDF' : 'USD'
  return (
    <button
      type="button"
      aria-label={`Prix affichés en ${currency === 'USD' ? 'dollars' : 'francs congolais'}. Passer en ${next === 'USD' ? 'dollars' : 'francs congolais'}`}
      onClick={() => currencyStore.set(next)}
      className={cn('inline-flex min-h-10 items-center gap-gutter-xs border border-border-subtle bg-soft-gray px-gutter-md font-label text-label-md text-primary-navy hover:bg-primary-navy-container', focus)}
    >
      <ArrowLeftRight className="size-4" aria-hidden="true" />
      {currency === 'USD' ? 'USD' : 'FC'}
    </button>
  )
}

export function StorefrontHeader() {
  const count = useCart().length
  const unread = useUnreadCount()
  const { data: categories } = useCategories()
  const { data: contact } = useContact()
  const action = cn('relative flex-col items-center px-gutter-sm py-gutter-xs font-label text-label-sm text-primary-navy hover:text-express-orange-text', focus)

  return (
    <header className="border-b border-border-subtle bg-pure-white md:sticky md:top-0 md:z-40">
      <div className="bg-primary-navy text-on-primary-navy">
        <PageContainer className="flex items-center justify-between gap-gutter-lg py-gutter-sm font-label text-label-md">
          <span>Importez plus facilement de la Chine en RDC</span>
          {contact?.whatsapp && (
            <a
              href={whatsappUrl(contact.whatsapp, 'Bonjour Chine Express RDC')}
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-gutter-xs hover:text-gold-accent"
            >
              <MessageCircle className="size-4" aria-hidden="true" />
              <span>
                WhatsApp<span className="hidden md:inline"> : {contact.whatsapp}</span>
              </span>
            </a>
          )}
        </PageContainer>
      </div>

      <PageContainer className="flex flex-wrap items-center justify-between gap-gutter-md py-gutter-md md:flex-nowrap md:gap-gutter-xl">
        <Logo />
        <SearchForm className="order-last w-full md:order-none md:max-w-2xl md:flex-1" />
        <div className="flex items-center gap-gutter-sm">
          <CurrencyToggle />
          <Link to="/compte" className={cn(action, 'hidden md:flex')}>
            <UserRound className="size-6" aria-hidden="true" />
            Compte
            <CountBadge count={unread} unit="notification" />
          </Link>
          <Link to="/panier" className={cn(action, 'hidden md:flex')}>
            <ShoppingCart className="size-6" aria-hidden="true" />
            Panier
            <CountBadge count={count} unit="article" />
          </Link>
        </div>
      </PageContainer>

      <nav aria-label="Catégories" className="hidden border-t border-border-subtle md:block">
        <PageContainer className="flex items-center gap-gutter-xl overflow-x-auto py-gutter-sm font-label text-label-md whitespace-nowrap">
          {categories
            ?.filter(({ parent_id }) => parent_id === null)
            .slice(0, 8)
            .map(({ id, name, slug }) => (
              <Link key={id} to={`/catalogue?categorie=${slug}`} className={cn('text-dark-text hover:text-express-orange-text', focus)}>
                {name}
              </Link>
            ))}
          {[
            ['/catalogue', 'Tout le catalogue'],
            ['/grossistes', 'Grossistes'],
            ['/calculateur-fret', 'Calculateur de fret'],
            ['/aide', 'Aide'],
          ].map(([to, label]) => (
            <NavLink key={to} to={to!} className={cn('text-express-orange-text hover:underline', focus)}>
              {label}
            </NavLink>
          ))}
        </PageContainer>
      </nav>
    </header>
  )
}

export function CountBadge({ count, unit }: { count: number; unit: string }) {
  if (count === 0) return null

  return (
    <span className="absolute -top-0.5 right-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-express-orange px-gutter-xs text-label-sm text-on-express-orange tabular-nums">
      {count}
      <span className="sr-only"> {unit}{count > 1 && 's'}</span>
    </span>
  )
}
