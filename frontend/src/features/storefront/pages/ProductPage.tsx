import { ChevronRight, MessageCircle, Share2, ShoppingCart } from 'lucide-react'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { ApiError } from '@/services/apiError'
import { addProduct, MAX_LINES } from '@/store/cart'
import { cn } from '@/utils/cn'
import { toCents } from '@/utils/money'
import { LoadError, Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { Price } from '../components/Price'
import { ProductImage } from '@/components/shared/ProductImage'
import { QuantityInput } from '../components/QuantityInput'
import { useContact, useProduct } from '../hooks/queries'
import { unitCents } from '../pricing'
import type { Product, ProductVariant } from '../types'
import { whatsappUrl } from '../whatsapp'

function Gallery({ product }: { product: Product }) {
  const [selected, setSelected] = useState(() => Math.max(0, product.images.findIndex(({ is_primary }) => is_primary)))
  const image = product.images[selected]

  return (
    <div className="flex flex-col gap-gutter-md">
      <ProductImage url={image?.url ?? null} alt={image?.alt_text ?? product.name} eager className="rounded-md border border-border-subtle" />
      {product.images.length > 1 && (
        <ul className="grid grid-cols-5 gap-gutter-sm">
          {product.images.map(({ id, url }, index) => (
            <li key={id}>
              <button
                type="button"
                aria-label={`Photo ${index + 1}`}
                aria-pressed={index === selected}
                onClick={() => setSelected(index)}
                className={cn(
                  'block w-full overflow-hidden rounded border-2 border-border-subtle focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none',
                  index === selected && 'border-express-orange',
                )}
              >
                <ProductImage url={url} alt="" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

function PriceTable({ variant, quantity }: { variant: ProductVariant; quantity: number }) {
  if (variant.indicative_price === null) {
    return <p className="font-title text-title-lg text-primary-navy">Prix sur devis</p>
  }

  const steps = [{ min_quantity: variant.minimum_order_quantity, unit_price: variant.indicative_price }, ...variant.price_tiers]
  const active = steps.findLastIndex(({ min_quantity }) => quantity >= min_quantity)

  return (
    <ul className="grid grid-cols-2 gap-gutter-sm sm:grid-cols-3">
      {steps.map(({ min_quantity, unit_price }, index) => (
        <li
          key={min_quantity}
          aria-current={index === active ? 'true' : undefined}
          className={cn('rounded border border-border-subtle bg-soft-gray p-gutter-md', index === active && 'border-express-orange bg-express-orange-container')}
        >
          <span className="block text-body-sm">Dès {min_quantity}</span>
          <Price cents={toCents(unit_price)} className="font-title text-title-lg text-primary-navy" />
        </li>
      ))}
    </ul>
  )
}

function Purchase({ product }: { product: Product }) {
  const [variant, setVariant] = useState<ProductVariant | null>(product.variants[0] ?? null)
  const minimum = variant?.minimum_order_quantity ?? 1
  const [quantity, setQuantity] = useState(minimum)
  const [result, setResult] = useState<'added' | 'full' | null>(null)
  const unit = variant && unitCents(variant, quantity)

  function choose(next: ProductVariant) {
    setVariant(next)
    setQuantity((current) => Math.max(current, next.minimum_order_quantity))
    setResult(null)
  }

  function add() {
    const added = addProduct({
      productId: product.id,
      variantId: variant?.id ?? null,
      slug: product.slug,
      name: product.name,
      variantName: variant?.name ?? null,
      imageUrl: (product.images.find(({ is_primary }) => is_primary) ?? product.images[0])?.url ?? null,
      quantity,
    })
    setResult(added ? 'added' : 'full')
  }

  return (
    <div className="flex flex-col gap-gutter-xl">
      {variant ? <PriceTable variant={variant} quantity={quantity} /> : <p className="font-title text-title-lg text-primary-navy">Prix et disponibilité sur devis</p>}

      {product.variants.length > 1 && (
        <fieldset>
          <legend className="mb-gutter-sm font-label text-label-lg text-dark-text">Modèle</legend>
          <div className="flex flex-wrap gap-gutter-sm">
            {product.variants.map((option) => (
              <label
                key={option.id}
                className="flex min-h-11 cursor-pointer items-center rounded border border-border-subtle bg-pure-white px-gutter-lg has-checked:border-primary-navy has-checked:bg-primary-navy-container has-focus-visible:ring-2 has-focus-visible:ring-primary-navy"
              >
                <input type="radio" name="variant" className="sr-only" checked={option.id === variant?.id} onChange={() => choose(option)} />
                {option.name}
              </label>
            ))}
          </div>
        </fieldset>
      )}

      <div className="flex flex-wrap items-center gap-gutter-lg">
        <QuantityInput label="Quantité" value={quantity} minimum={minimum} onChange={(next) => { setQuantity(next); setResult(null) }} />
        <span className="text-light-on-surface-variant">Quantité minimale : {minimum}</span>
      </div>

      {unit !== null && (
        <dl className="rounded-md bg-soft-gray p-gutter-lg">
          <div className="flex justify-between gap-gutter-lg font-title text-title-md text-primary-navy">
            <dt>Marchandise (indicatif)</dt>
            <dd><Price cents={unit * quantity} /></dd>
          </div>
          <div className="mt-gutter-sm flex justify-between gap-gutter-lg text-light-on-surface-variant">
            <dt>Frais de service</dt>
            <dd>Confirmés dans le devis</dd>
          </div>
          <div className="mt-gutter-sm flex justify-between gap-gutter-lg text-light-on-surface-variant">
            <dt>Transport international</dt>
            <dd>Payé séparément</dd>
          </div>
        </dl>
      )}

      <Button className="min-h-12 w-full" onClick={add}>
        <ShoppingCart className="size-5" aria-hidden="true" />
        Ajouter à ma demande de devis
      </Button>
      <div role="status">
        {result === 'added' && (
          <p className="flex flex-wrap items-center justify-between gap-gutter-md rounded bg-success-container p-gutter-md text-on-success-container">
            Ajouté au panier.
            <Link to="/panier" className="font-semibold underline">Voir le panier</Link>
          </p>
        )}
      </div>
      {result === 'full' && <FormAlert>Le panier contient déjà {MAX_LINES} articles. Envoyez d’abord cette demande.</FormAlert>}
    </div>
  )
}

function Details({ product }: { product: Product }) {
  const { data: contact } = useContact()
  const url = `${window.location.origin}/produits/${product.slug}`
  const facts = [...(product.brand ? [{ name: 'Marque', value: product.brand }] : []), ...product.attributes]

  return (
    <PageContainer className="py-gutter-lg md:py-gutter-2xl">
      <nav aria-label="Fil d’Ariane" className="mb-gutter-lg flex flex-wrap items-center gap-gutter-xs text-light-on-surface-variant">
        <Link to="/catalogue" className="hover:underline">Catalogue</Link>
        {product.category && (
          <>
            <ChevronRight className="size-4" aria-hidden="true" />
            <Link to={`/catalogue?categorie=${product.category.slug}`} className="hover:underline">{product.category.name}</Link>
          </>
        )}
      </nav>

      <div className="grid gap-gutter-2xl md:grid-cols-2">
        <Gallery product={product} />
        <div className="min-w-0">
          <h1 className="font-headline text-headline-md break-words text-primary-navy md:text-headline-lg">{product.name}</h1>
          {product.short_description && <p className="mt-gutter-sm text-body-md text-light-on-surface-variant">{product.short_description}</p>}
          <div className="mt-gutter-xl">
            <Purchase product={product} />
          </div>
          <div className="mt-gutter-lg flex flex-wrap gap-gutter-md">
            {contact?.whatsapp && (
              <a href={whatsappUrl(contact.whatsapp, `Bonjour, j’ai une question sur : ${product.name}\n${url}`)} target="_blank" rel="noreferrer" className={buttonClass('outline', 'min-h-11')}>
                <MessageCircle className="size-4" aria-hidden="true" />
                Poser une question
              </a>
            )}
            <a href={whatsappUrl(null, `${product.name}\n${url}`)} target="_blank" rel="noreferrer" className={buttonClass('outline', 'min-h-11')}>
              <Share2 className="size-4" aria-hidden="true" />
              Partager sur WhatsApp
            </a>
          </div>
        </div>
      </div>

      {(product.description || facts.length > 0) && (
        <div className="mt-section grid items-start gap-gutter-xl md:grid-cols-2">
          {product.description && (
            <Card className="p-gutter-xl">
              <h2 className="mb-gutter-md font-headline text-headline-sm text-primary-navy">Description</h2>
              <p className="text-body-md break-words whitespace-pre-line">{product.description}</p>
            </Card>
          )}
          {facts.length > 0 && (
            <Card className="p-gutter-xl">
              <h2 className="mb-gutter-md font-headline text-headline-sm text-primary-navy">Caractéristiques</h2>
              <dl className="divide-y divide-border-subtle">
                {facts.map(({ name, value }) => (
                  <div key={`${name}-${value}`} className="flex justify-between gap-gutter-lg py-gutter-md">
                    <dt className="text-light-on-surface-variant">{name}</dt>
                    <dd className="min-w-0 text-right break-words">{value}</dd>
                  </div>
                ))}
              </dl>
            </Card>
          )}
        </div>
      )}
    </PageContainer>
  )
}

export function ProductPage() {
  const { slug = '' } = useParams()
  const { data: product, error, refetch } = useProduct(slug)
  const missing = error instanceof ApiError && error.status === 404

  usePageMeta({
    title: product?.name ?? (missing ? 'Produit introuvable' : 'Produit'),
    description: product ? (product.short_description ?? `${product.name} : prix indicatif et devis depuis la Chine vers la RDC.`) : undefined,
    noindex: missing,
  })

  // La clé réinitialise la photo, le modèle et la quantité quand on change de produit.
  if (product && !missing) return <Details key={product.id} product={product} />

  return (
    <PageContainer className="py-section">
      {missing ? (
        <Notice title="Produit introuvable">
          <p className="text-light-on-surface-variant">Il a peut-être été retiré du catalogue.</p>
          <Link to="/catalogue" className={buttonClass('secondary')}>Voir le catalogue</Link>
        </Notice>
      ) : error ? (
        <LoadError error={error} onRetry={refetch} />
      ) : (
        <div role="status" className="grid gap-gutter-2xl md:grid-cols-2">
          <span className="sr-only">Chargement du produit…</span>
          <div className="aspect-square animate-pulse rounded-md bg-light-outline motion-reduce:animate-none" />
          <div className="h-64 animate-pulse rounded-md bg-light-outline motion-reduce:animate-none" />
        </div>
      )}
    </PageContainer>
  )
}
