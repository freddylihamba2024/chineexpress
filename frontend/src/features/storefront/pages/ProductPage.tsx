import { Check, ChevronRight, CircleCheck, MessageCircle, Share2, ShieldCheck, ShoppingCart, Truck } from 'lucide-react'
import { useId, useRef, useState, type ReactNode } from 'react'
import { Link, useParams } from 'react-router'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { buttonClass } from '@/components/ui/buttonClass'
import { usePageMeta } from '@/hooks/usePageMeta'
import { ApiError } from '@/services/apiError'
import { addProduct, MAX_LINES } from '@/store/cart'
import { cn } from '@/utils/cn'
import { toCents } from '@/utils/money'
import { photoGroup, sharedImage, variantFor, variantOptions, variantsWith } from '@/utils/variantOptions'
import { LoadError, Notice } from '@/components/shared/Notice'
import { PageContainer } from '@/components/shared/PageContainer'
import { ProductImage } from '@/components/shared/ProductImage'
import { Price } from '../components/Price'
import { ProductGallery, type GalleryHandle } from '../components/ProductGallery'
import { ProductSections, SimilarProducts } from '../components/ProductSections'
import { QuantityInput } from '../components/QuantityInput'
import { useContact, useProduct } from '../hooks/queries'
import { unitCents } from '../pricing'
import type { Product, ProductVariant } from '../types'
import { whatsappUrl } from '../whatsapp'

const pieces = (count: number) => `${count.toLocaleString('fr-FR')} pièce${count > 1 ? 's' : ''}`

const guarantees = [
  { icon: ShieldCheck, text: 'Prix confirmé avant paiement' },
  { icon: CircleCheck, text: 'Rien n’est acheté sans votre accord' },
  { icon: Truck, text: 'Suivi jusqu’en RDC' },
]

function Prices({ variant, quantity }: { variant: ProductVariant | null; quantity: number }) {
  if (!variant || variant.indicative_price === null) {
    return (
      <div>
        <p className="font-headline text-headline-lg text-primary-navy">{variant ? 'Prix sur devis' : 'Prix et disponibilité sur devis'}</p>
        <p className="mt-gutter-xs text-light-on-surface-variant">Nous vérifions auprès du fournisseur, puis nous vous envoyons un devis.</p>
      </div>
    )
  }
  if (variant.price_tiers.length === 0) return <Price cents={toCents(variant.indicative_price)} className="font-headline text-headline-lg text-primary-navy" />

  const steps = [{ min_quantity: variant.minimum_order_quantity, unit_price: variant.indicative_price }, ...variant.price_tiers]
  const active = steps.findLastIndex(({ min_quantity }) => quantity >= min_quantity)

  return (
    <ul aria-label="Prix par quantité" className="flex gap-gutter-sm overflow-x-auto md:grid md:grid-cols-3">
      {steps.map(({ min_quantity, unit_price }, index) => {
        const next = steps[index + 1]
        return (
          <li
            key={min_quantity}
            aria-current={index === active ? 'true' : undefined}
            className={cn(
              'flex min-w-28 flex-1 shrink-0 flex-col justify-between md:min-w-0 gap-gutter-xs rounded-md border border-border-subtle p-gutter-md',
              index === active && 'border-primary-navy bg-express-orange-container',
            )}
          >
            <span className="text-body-sm">{next ? `${min_quantity.toLocaleString('fr-FR')} à ${pieces(next.min_quantity - 1)}` : `${pieces(min_quantity)} et plus`}</span>
            <Price cents={toCents(unit_price)} className={cn('font-title text-title-lg text-primary-navy', index === active && 'text-headline-lg')} />
          </li>
        )
      })}
    </ul>
  )
}

function Options({ product, variant, onChoose }: { product: Product; variant: ProductVariant; onChoose: (variant: ProductVariant) => void }) {
  const id = useId()
  const options = variantOptions(product.variants)
  const chosen = options.rows.get(variant.id) ?? []
  const withPhotos = photoGroup(options)
  const photoOf = (index: number, value: string) => {
    const id = index === withPhotos ? sharedImage(variantsWith(product.variants, options, index, value)) : null
    return product.images.find((image) => image.id === id)?.url
  }

  return options.groups.map(({ name, values }, index) => (
    <fieldset key={index} className="min-w-0">
      <legend className="mb-gutter-sm text-body-md font-semibold break-words">
        {name} : <span className="text-primary-navy">{chosen[index]}</span>
      </legend>
      <div className="flex flex-wrap gap-gutter-sm">
        {values.map((value) => {
          const target = variantFor(product.variants, options, variant, index, value)
          const photo = photoOf(index, value)
          return (
            <label
              key={value}
              className={cn(
                'flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-gutter-sm rounded border border-border-subtle bg-pure-white px-gutter-md hover:border-primary-navy',
                'has-checked:border-primary-navy has-checked:bg-primary-navy-container has-checked:font-semibold has-checked:text-primary-navy',
                'has-focus-visible:ring-2 has-focus-visible:ring-primary-navy',
                'has-disabled:cursor-not-allowed has-disabled:border-border-subtle has-disabled:text-light-on-surface-variant has-disabled:line-through',
              )}
            >
              <input type="radio" name={`${id}-${index}`} className="sr-only" disabled={target === null} checked={chosen[index] === value} onChange={() => target && onChoose(target)} />
              {photo && <ProductImage url={photo} alt="" className="size-8 shrink-0 rounded-sm bg-pure-white object-contain" />}
              <span className="min-w-0 break-words">{value}</span>
            </label>
          )
        })}
      </div>
    </fieldset>
  ))
}

function Row({ label, children, className }: { label: string; children: ReactNode; className?: string }) {
  return (
    <div className={cn('flex items-baseline justify-between gap-gutter-md', className)}>
      <dt className="text-light-on-surface-variant">{label}</dt>
      <dd className="text-right">{children}</dd>
    </div>
  )
}

function Added() {
  return (
    <p className="flex flex-wrap items-center justify-between gap-x-gutter-md rounded bg-success-container px-gutter-md text-on-success-container">
      Ajouté au panier.
      <Link to="/panier" className="inline-flex min-h-11 items-center font-semibold underline">Voir le panier</Link>
    </p>
  )
}

const panel = 'min-w-0 rounded-md border border-border-subtle bg-pure-white p-gutter-lg md:p-gutter-xl'

function Details({ product }: { product: Product }) {
  const { data: contact } = useContact()
  const gallery = useRef<GalleryHandle>(null)
  const primary = product.images.find(({ is_primary }) => is_primary) ?? product.images[0]
  // Le choix de départ correspond à la photo affichée, si une variante a cette photo.
  const [variant, setVariant] = useState<ProductVariant | null>(() => product.variants.find(({ image_id }) => image_id !== null && image_id === primary?.id) ?? product.variants[0] ?? null)
  const minimum = variant?.minimum_order_quantity ?? 1
  const [quantity, setQuantity] = useState(minimum)
  const [result, setResult] = useState<'added' | 'full' | null>(null)
  const unit = variant && unitCents(variant, quantity)
  const url = `${window.location.origin}/produits/${product.slug}`

  function choose(next: ProductVariant) {
    // Changer de taille ne quitte pas la photo que le client regarde.
    if (next.image_id !== null && next.image_id !== variant?.image_id) gallery.current?.showImage(next.image_id)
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
      imageUrl: (product.images.find(({ id }) => id === variant?.image_id) ?? primary)?.url ?? null,
      quantity,
    })
    setResult(added ? 'added' : 'full')
  }

  const full = result === 'full' && <FormAlert>Le panier contient déjà {MAX_LINES} articles. Envoyez d’abord cette demande.</FormAlert>

  return (
    <div className="bg-soft-gray">
      <PageContainer className="flex flex-col gap-gutter-lg py-gutter-lg md:gap-gutter-xl md:py-gutter-xl">
        <div className="grid items-start gap-gutter-lg md:grid-cols-2 lg:grid-cols-12 lg:gap-gutter-xl">
          <div className="min-w-0 lg:col-span-5">
            <ProductGallery ref={gallery} product={product} />
          </div>

          <div className={cn(panel, 'flex flex-col gap-gutter-lg lg:col-span-4')}>
            <div className="flex flex-col items-start gap-gutter-sm">
              <nav aria-label="Fil d’Ariane" className="flex flex-wrap items-center gap-gutter-xs text-body-sm text-light-on-surface-variant">
                <Link to="/catalogue" className="hover:underline">Catalogue</Link>
                {product.category && (
                  <>
                    <ChevronRight className="size-4" aria-hidden="true" />
                    <Link to={`/catalogue?categorie=${product.category.slug}`} className="hover:underline">{product.category.name}</Link>
                  </>
                )}
              </nav>
              {variant && variant.price_tiers.length > 0 && (
                <span className="rounded-full border border-gold-accent bg-gold-container px-gutter-md py-gutter-xs text-body-sm font-semibold">Prix de gros</span>
              )}
              <h1 className="max-w-full font-headline text-headline-lg break-words text-primary-navy">{product.name}</h1>
              {product.short_description && <p className="max-w-full break-words text-light-on-surface-variant">{product.short_description}</p>}
            </div>
            {/* Sur mobile, le prix suit directement la photo. */}
            <div className="min-w-0 max-md:order-first">
              <Prices variant={variant} quantity={quantity} />
            </div>
            {variant && product.variants.length > 1 && <Options product={product} variant={variant} onChoose={choose} />}
            {product.attributes.length > 0 && (
              <ul className="flex flex-col gap-gutter-sm border-t border-border-subtle pt-gutter-lg">
                {product.attributes.slice(0, 4).map(({ name, value }) => (
                  <li key={`${name}-${value}`} className="flex gap-gutter-sm">
                    <Check className="mt-0.5 size-4 shrink-0 text-success-green" aria-hidden="true" />
                    <span className="min-w-0 break-words">{name} : {value}</span>
                  </li>
                ))}
              </ul>
            )}
          </div>

          <aside aria-label="Votre demande" className={cn(panel, 'flex flex-col gap-gutter-lg md:col-span-2 lg:sticky lg:top-36 lg:col-span-3')}>
            <div className="flex flex-col gap-gutter-sm">
              <span aria-hidden="true" className="font-semibold">Quantité</span>
              <QuantityInput label="Quantité" value={quantity} minimum={minimum} onChange={(next) => { setQuantity(next); setResult(null) }} />
              <span className="text-body-sm text-light-on-surface-variant">Minimum : {pieces(minimum)}</span>
            </div>
            <dl className="flex flex-col gap-gutter-sm border-t border-border-subtle pt-gutter-lg">
              <Row label="Prix par pièce">{unit === null ? 'Sur devis' : <Price cents={unit} className="font-semibold text-primary-navy" />}</Row>
              {unit !== null && (
                <Row label="Marchandise (indicatif)" className="border-t border-border-subtle pt-gutter-sm">
                  <Price cents={unit * quantity} className="font-title text-title-lg text-primary-navy" />
                </Row>
              )}
              <Row label="Frais de service" className="text-body-sm">confirmés dans le devis</Row>
              <Row label="Transport international" className="text-body-sm">payé séparément</Row>
            </dl>
            <div className="flex flex-col gap-gutter-sm">
              <div className="hidden md:block">
                <Button className="min-h-12 w-full" onClick={add}>
                  <ShoppingCart className="size-5 shrink-0" aria-hidden="true" />
                  Ajouter à ma demande de devis
                </Button>
                <div role="status" className="*:mt-gutter-sm">{result === 'added' && <Added />}</div>
                <div className="*:mt-gutter-sm">{full}</div>
              </div>
              {contact?.whatsapp && (
                <a href={whatsappUrl(contact.whatsapp, `Bonjour, j’ai une question sur : ${product.name}\n${url}`)} target="_blank" rel="noreferrer" className={buttonClass('outline', 'min-h-11')}>
                  <MessageCircle className="size-4 shrink-0" aria-hidden="true" />
                  Poser une question sur WhatsApp
                </a>
              )}
              <a href={whatsappUrl(null, `${product.name}\n${url}`)} target="_blank" rel="noreferrer" className="inline-flex min-h-11 items-center justify-center gap-gutter-sm rounded font-semibold text-express-orange-text hover:underline focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none">
                <Share2 className="size-4" aria-hidden="true" />
                Partager sur WhatsApp
              </a>
            </div>
          </aside>
        </div>

        <ul className="grid gap-gutter-sm md:grid-cols-3 md:gap-gutter-lg">
          {guarantees.map(({ icon: Icon, text }) => (
            <li key={text} className="flex items-center gap-gutter-md rounded-md border border-border-subtle bg-pure-white p-gutter-md font-semibold md:p-gutter-lg">
              <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-success-container text-on-success-container">
                <Icon className="size-5" aria-hidden="true" />
              </span>
              {text}
            </li>
          ))}
        </ul>

        <ProductSections product={product} variant={variant} />
        {product.category && <SimilarProducts product={product} category={product.category.slug} />}
      </PageContainer>

      {/* Reste au-dessus de la navigation, puis s'arrête avant le pied de page. */}
      <div className="sticky bottom-[calc(3.5rem+1px+env(safe-area-inset-bottom))] z-30 flex flex-col gap-gutter-sm border-t border-border-subtle bg-pure-white px-page-margin-mobile py-gutter-md md:hidden">
        <div role="status" className="empty:-mb-gutter-sm">{result === 'added' && <Added />}</div>
        {full}
        <div className="flex items-center justify-between gap-gutter-md">
          <p className="min-w-0">
            <span className="block font-title text-title-lg text-primary-navy">{unit === null ? 'Prix sur devis' : <><Price cents={unit * quantity} /> indicatif</>}</span>
            <span className="block text-body-sm text-light-on-surface-variant">Transport payé séparément</span>
          </p>
          <Button className="min-h-11 shrink-0" onClick={add}>Ajouter au devis</Button>
        </div>
      </div>
    </div>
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
