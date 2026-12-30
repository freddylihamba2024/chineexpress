import { ChevronDown, Plane, Ship } from 'lucide-react'
import { useEffect, useState, type ReactNode } from 'react'
import { Link } from 'react-router'
import { ProductImage } from '@/components/shared/ProductImage'
import { cn } from '@/utils/cn'
import { useCatalog } from '../hooks/queries'
import { mainQuestions } from '../questions'
import type { Product, ProductVariant } from '../types'
import { Faq, type Question } from './Faq'
import { ProductCardItem } from './ProductCardItem'

interface Section {
  id: string
  title: string
  content: ReactNode
}

const transports = [
  { icon: Plane, title: 'Transport par avion', text: 'Plus rapide, adapté aux petites quantités. Calculé au poids et payé séparément de la marchandise.' },
  { icon: Ship, title: 'Transport par bateau', text: 'Adapté aux gros volumes. Calculé au mètre cube et payé séparément de la marchandise.' },
]

const steps = [
  { title: 'Demande', text: 'Choisissez le modèle et la quantité, puis ajoutez le produit à votre demande.' },
  { title: 'Devis', text: 'Vous recevez le prix confirmé et les frais de service. Vous êtes libre de refuser.' },
  { title: 'Achat en Chine', text: 'Après votre accord et votre paiement, nous passons la commande pour vous.' },
  { title: 'Livraison en RDC', text: 'Expédition par avion ou par bateau, suivie depuis votre compte jusqu’à la réception.' },
]

const mixQuestion: Question = {
  question: 'Puis-je commander plusieurs modèles de ce produit ?',
  answer: 'Oui. Ajoutez chaque modèle à votre demande. La quantité minimale s’applique à chaque modèle.',
}

/** « 0.580 » → « 580 g par pièce ». */
function weightLabel(weight: string): string {
  const kilos = Number(weight)
  const [value, unit] = kilos < 1 ? [kilos * 1000, 'g'] : [kilos, 'kg']
  return `${value.toLocaleString('fr-FR', { maximumFractionDigits: 3 })} ${unit} par pièce`
}

function facts(product: Product, variant: ProductVariant | null) {
  const weight = Number(variant?.weight_kg) > 0 && !product.attributes.some(({ name }) => /^poids/i.test(name)) ? variant?.weight_kg : null

  return [
    ...(product.brand ? [{ name: 'Marque', value: product.brand }] : []),
    ...product.attributes,
    ...(weight ? [{ name: 'Poids', value: weightLabel(weight) }] : []),
  ]
}

function sectionsOf(product: Product, variant: ProductVariant | null): Section[] {
  const rows = facts(product, variant)
  const photos = product.images.length > 2 ? product.images.slice(-2) : []

  return [
    ...(product.description
      ? [{
          id: 'description',
          title: 'Description',
          content: (
            <>
              <p className="max-w-3xl text-body-md break-words whitespace-pre-line">{product.description}</p>
              {photos.length > 0 && (
                <div className="mt-gutter-xl grid gap-gutter-lg md:grid-cols-2">
                  {photos.map(({ id, url, alt_text }) => (
                    <div key={id} className="rounded-md border border-border-subtle p-gutter-lg">
                      <ProductImage url={url} alt={alt_text ?? ''} className="mx-auto max-w-80 bg-pure-white object-contain" />
                    </div>
                  ))}
                </div>
              )}
            </>
          ),
        }]
      : []),
    ...(rows.length > 0
      ? [{
          id: 'caracteristiques',
          title: 'Caractéristiques',
          content: (
            <div className="overflow-hidden rounded-md border border-border-subtle">
              <table className="w-full text-left text-body-md">
                <tbody className="divide-y divide-border-subtle">
                  {rows.map(({ name, value }) => (
                    <tr key={`${name}-${value}`} className="align-top even:bg-soft-gray">
                      <th scope="row" className="w-1/3 px-gutter-lg py-gutter-md font-semibold break-words">{name}</th>
                      <td className="px-gutter-lg py-gutter-md break-words text-light-on-surface-variant">{value}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ),
        }]
      : []),
    {
      id: 'transport',
      title: 'Transport',
      content: (
        <>
          <ul className="grid gap-gutter-lg md:grid-cols-2">
            {transports.map(({ icon: Icon, title, text }) => (
              <li key={title} className="rounded-md border border-border-subtle bg-soft-gray p-gutter-lg">
                <h3 className="flex items-center gap-gutter-sm font-title text-title-md text-primary-navy">
                  <Icon className="size-5" aria-hidden="true" />
                  {title}
                </h3>
                <p className="mt-gutter-sm text-light-on-surface-variant">{text}</p>
              </li>
            ))}
          </ul>
          <Link to="/calculateur-fret" className="mt-gutter-md inline-flex min-h-11 items-center font-semibold text-express-orange-text hover:underline">
            Ouvrir le calculateur de fret
          </Link>
        </>
      ),
    },
    {
      id: 'etapes',
      title: 'Comment ça marche',
      content: (
        <ol className="grid gap-gutter-md md:grid-cols-2 md:gap-gutter-lg lg:grid-cols-4">
          {steps.map(({ title, text }, index) => (
            <li key={title} className="rounded-md border border-border-subtle bg-soft-gray p-gutter-lg">
              <span aria-hidden="true" className="flex size-7 items-center justify-center rounded-full bg-primary-navy-container text-body-sm font-bold text-primary-navy">{index + 1}</span>
              <h3 className="mt-gutter-sm font-title text-title-md text-primary-navy">{title}</h3>
              <p className="mt-gutter-xs text-light-on-surface-variant">{text}</p>
            </li>
          ))}
        </ol>
      ),
    },
    {
      id: 'questions',
      title: 'Questions fréquentes',
      content: <Faq questions={[...(product.variants.length > 1 ? [mixQuestion] : []), ...mainQuestions]} />,
    },
  ]
}

/** Section affichée sous les onglets, pour souligner le bon. */
function useCurrentSection(ids: string): string | undefined {
  const [current, setCurrent] = useState(() => ids.split(' ')[0])

  useEffect(() => {
    const observer = new IntersectionObserver(
      (entries) => {
        const visible = entries.find(({ isIntersecting }) => isIntersecting)
        if (visible) setCurrent(visible.target.id)
      },
      // Une ligne fine, un peu sous les onglets.
      { rootMargin: '-30% 0px -69% 0px' },
    )
    ids.split(' ').forEach((id) => {
      const element = document.getElementById(id)
      if (element) observer.observe(element)
    })
    return () => observer.disconnect()
  }, [ids])

  return current
}

/** Onglets et sections sur ordinateur, sections à déplier sur mobile. */
export function ProductSections({ product, variant }: { product: Product; variant: ProductVariant | null }) {
  const sections = sectionsOf(product, variant)
  const current = useCurrentSection(sections.map(({ id }) => id).join(' '))
  const [opened, setOpened] = useState<string[]>(() => sections.slice(0, 1).map(({ id }) => id))
  const toggle = (id: string) => setOpened((ids) => (ids.includes(id) ? ids.filter((other) => other !== id) : [...ids, id]))

  return (
    <div className="flex flex-col gap-gutter-sm md:gap-gutter-xl">
      <nav aria-label="Sections du produit" className="sticky top-34 z-30 hidden gap-gutter-xl overflow-x-auto rounded-md border border-border-subtle bg-pure-white px-gutter-lg shadow-sm md:flex">
        {sections.map(({ id, title }) => (
          <a
            key={id}
            href={`#${id}`}
            aria-current={id === current ? 'true' : undefined}
            onClick={(event) => {
              // Sans entrée d'historique : « Retour » quitte la fiche.
              event.preventDefault()
              document.getElementById(id)?.scrollIntoView()
            }}
            className={cn(
              'flex min-h-11 shrink-0 items-center border-b-2 border-transparent font-title text-title-md text-light-on-surface-variant hover:text-primary-navy focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset',
              id === current && 'border-primary-navy text-primary-navy',
            )}
          >
            {title}
          </a>
        ))}
      </nav>

      {sections.map(({ id, title, content }) => {
        const open = opened.includes(id)
        return (
          <section key={id} id={id} className="min-w-0 scroll-mt-50 rounded-md border border-border-subtle bg-pure-white md:p-gutter-xl">
            <h2 className="font-headline text-headline-sm text-primary-navy">
              <button
                type="button"
                aria-expanded={open}
                aria-controls={`${id}-contenu`}
                onClick={() => toggle(id)}
                className="flex min-h-14 w-full items-center justify-between gap-gutter-lg rounded-md px-gutter-lg text-left focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset md:hidden"
              >
                {title}
                <ChevronDown className={cn('size-5 shrink-0 transition-transform', open && 'rotate-180')} aria-hidden="true" />
              </button>
              <span className="hidden md:inline">{title}</span>
            </h2>
            <div id={`${id}-contenu`} className={cn('px-gutter-lg pb-gutter-lg md:mt-gutter-lg md:p-0', !open && 'max-md:hidden')}>
              {content}
            </div>
          </section>
        )
      })}
    </div>
  )
}

const SIMILAR = 5

/** Autres produits de la même catégorie ; rien si elle n'en a pas d'autre. */
export function SimilarProducts({ product, category }: { product: Product; category: string }) {
  const { data } = useCatalog({ category, per_page: SIMILAR + 1 })
  const others = (data?.rows ?? []).filter(({ id }) => id !== product.id).slice(0, SIMILAR)
  if (others.length === 0) return null

  return (
    <section>
      <h2 className="mb-gutter-lg font-headline text-headline-sm text-primary-navy">Produits similaires</h2>
      <ul className="flex snap-x gap-gutter-md overflow-x-auto pb-gutter-xs md:grid md:grid-cols-5 md:gap-gutter-lg md:overflow-visible">
        {others.map((other) => (
          <li key={other.id} className="grid w-40 shrink-0 snap-start md:w-auto md:min-w-0">
            <ProductCardItem product={other} />
          </li>
        ))}
      </ul>
    </section>
  )
}
