import { Link2, Trash2 } from 'lucide-react'
import { Link } from 'react-router'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { removeLine, setQuantity } from '@/store/cart'
import { CartSummary } from '../components/CartSummary'
import { Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { Price } from '../components/Price'
import { ProductImage } from '@/components/shared/ProductImage'
import { QuantityInput } from '../components/QuantityInput'
import { useCartLines, type PricedLine } from '../hooks/useCartLines'

function LinePrice({ line, state }: PricedLine) {
  switch (state.status) {
    case 'loading':
      return <span className="text-light-on-surface-variant">Prix en cours…</span>
    case 'error':
      return <span className="text-light-on-surface-variant">Prix non disponible</span>
    case 'gone':
      return <span className="text-error">N’est plus disponible</span>
    case 'custom':
      return <span className="text-light-on-surface-variant">Sur devis</span>
    case 'ready':
      if (state.unit === null) return <span className="text-light-on-surface-variant">Sur devis</span>
      return (
        <span className="flex flex-col sm:items-end">
          <Price cents={state.unit * line.quantity} className="font-title text-title-md text-primary-navy" />
          <span className="text-body-sm text-light-on-surface-variant">
            <Price cents={state.unit} /> l’unité
          </span>
        </span>
      )
  }
}

function Line({ line, state }: PricedLine) {
  const minimum = state.status === 'ready' ? state.minimum : 1

  return (
    <li className="flex gap-gutter-lg py-gutter-lg">
      <div className="w-20 shrink-0">
        {line.kind === 'product' ? (
          <ProductImage url={line.imageUrl} alt="" className="rounded" />
        ) : (
          <span className="flex aspect-square items-center justify-center rounded bg-soft-gray text-primary-navy">
            <Link2 className="size-6" aria-hidden="true" />
          </span>
        )}
      </div>
      <div className="flex min-w-0 flex-1 flex-col gap-gutter-sm">
        <div className="flex flex-col justify-between gap-gutter-xs sm:flex-row sm:gap-gutter-lg">
          <div className="min-w-0">
            <h2 className="font-title text-title-md break-words text-dark-text">
              {line.kind === 'product' ? <Link to={`/produits/${line.slug}`} className="hover:underline">{line.name}</Link> : line.name}
            </h2>
            {line.kind === 'product'
              ? line.variantName && <p className="text-light-on-surface-variant">{line.variantName}</p>
              : [line.referenceUrl, line.note].map((text) => text && <p key={text} className="line-clamp-2 break-all text-light-on-surface-variant">{text}</p>)}
          </div>
          <div className="flex shrink-0 sm:justify-end"><LinePrice line={line} state={state} /></div>
        </div>
        {line.quantity < minimum && <p role="alert" className="text-error">La quantité minimale est maintenant de {minimum}.</p>}
        <div className="flex items-center justify-between gap-gutter-md">
          {state.status === 'gone' ? <span /> : (
            <QuantityInput label={`Quantité de ${line.name}`} value={line.quantity} minimum={minimum} onChange={(next) => setQuantity(line.id, next)} />
          )}
          <Button variant="outline" aria-label={`Supprimer ${line.name}`} className="size-11 p-0" onClick={() => removeLine(line.id)}>
            <Trash2 className="size-4" aria-hidden="true" />
          </Button>
        </div>
      </div>
    </li>
  )
}

export function CartPage() {
  usePageMeta({ title: 'Panier', noindex: true })
  const cart = useCartLines()
  const blocked = cart.hasProblem || cart.isLoading || cart.missing > 0

  return (
    <PageContainer className="py-gutter-xl md:py-gutter-2xl">
      <h1 className="mb-gutter-xl font-headline text-headline-md text-primary-navy md:text-headline-lg">Votre panier</h1>
      {cart.lines.length === 0 ? (
        <Notice title="Votre panier est vide">
          <p className="text-light-on-surface-variant">Ajoutez des produits, puis demandez un seul devis pour l’ensemble.</p>
          <Link to="/catalogue" className={buttonClass()}>Explorer le catalogue</Link>
        </Notice>
      ) : (
        <div className="grid items-start gap-gutter-xl lg:grid-cols-[1fr_360px]">
          <Card className="py-0">
            <ul className="divide-y divide-border-subtle">
              {cart.lines.map((priced) => <Line key={priced.line.id} {...priced} />)}
            </ul>
          </Card>
          <CartSummary subtotal={cart.subtotal} isPartial={cart.isPartial} orderMinimum={cart.orderMinimum}>
            {cart.missing > 0 && !cart.hasProblem && <p role="status" className="rounded-md bg-gold-container p-gutter-md text-on-gold-container">Ajoutez encore <Price cents={cart.missing} className="font-semibold" /> de marchandise pour demander un devis.</p>}
            {cart.hasProblem && <p className="text-error">Corrigez ou supprimez les articles signalés pour continuer.</p>}
            {blocked ? (
              <Button disabled className="min-h-12 w-full">Demander un devis</Button>
            ) : (
              <Link to="/panier/envoyer" className={buttonClass('primary', 'min-h-12 w-full')}>Demander un devis</Link>
            )}
            <Link to="/grossistes" className={buttonClass('outline', 'min-h-11 w-full')}>Ajouter un produit hors catalogue</Link>
          </CartSummary>
        </div>
      )}
    </PageContainer>
  )
}
