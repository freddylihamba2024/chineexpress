import { ArrowRight, CircleCheck, FileText, Plane } from 'lucide-react'
import { useState, type CSSProperties } from 'react'
import { Link } from 'react-router'
import { PageContainer } from '@/components/shared/PageContainer'
import { ProductImage } from '@/components/shared/ProductImage'
import { buttonClass } from '@/components/ui/buttonClass'
import { cn } from '@/utils/cn'
import { toCents } from '@/utils/money'
import { useNewProducts } from '../hooks/queries'
import type { ProductCard } from '../types'
import { PauseButton } from './PauseButton'
import { Price } from './Price'
import './HomeHero.css'

const words = ['business', 'boutique', 'maison', 'chantier']

/** En dessous, une suite serait plus courte que l'écran et laisserait un vide. */
const MIN_TILES = 8

/** Une suite par piste, décalée d'un tiers pour ne pas aligner les mêmes produits. */
function buildTracks(products: ProductCard[]): ProductCard[][] {
  const list = Array.from({ length: Math.ceil(MIN_TILES / products.length) }, () => products).flat()
  return [0, 1, 2].map((track) => {
    const start = Math.round((track * products.length) / 3)
    return [...list.slice(start), ...list.slice(0, start)]
  })
}

const tile = 'w-28 shrink-0 overflow-hidden rounded-md sm:w-44 lg:w-auto'

function Tile({ product }: { product: ProductCard }) {
  return (
    <Link to={`/produits/${product.slug}`} tabIndex={-1} className={cn(tile, 'group bg-pure-white text-dark-text')}>
      <ProductImage url={product.image_url} alt="" eager />
      <span className="block px-gutter-sm py-gutter-sm lg:px-gutter-md">
        <span className="block truncate text-body-sm group-hover:underline">{product.name}</span>
        <span className="block truncate text-title-md font-bold">
          {product.price_from === null ? 'Prix sur devis' : <Price cents={toCents(product.price_from)} />}
        </span>
      </span>
    </Link>
  )
}

/**
 * Décor cliquable à la souris et au doigt. Il est masqué aux lecteurs d'écran et au clavier :
 * les mêmes produits suivent dans « Nouveautés », sans répétition.
 */
function ProductWall() {
  const { data, error } = useNewProducts()
  const products = data?.rows.filter(({ image_url }) => image_url !== null) ?? []
  if (error || (data && products.length < 3)) return null

  const tracks = data ? buildTracks(products) : [[], [], []]

  return (
    <div className="relative -mx-page-margin-mobile md:-mx-page-margin lg:mx-0 lg:h-[460px]" aria-hidden="true">
      <div
        data-wall
        className="flex flex-col gap-gutter-md lg:absolute lg:-inset-x-gutter-sm lg:-inset-y-28 lg:grid lg:rotate-6 lg:grid-cols-3 lg:items-start lg:gap-gutter-lg"
      >
        {tracks.map((items, index) => (
          <div
            key={index}
            data-track={index === 1 ? 'inverse' : ''}
            style={{ '--duree': `${items.length * 6}s` } as CSSProperties}
            className={cn('flex w-max lg:w-auto lg:min-w-0 lg:flex-col', index === 2 && 'hidden lg:flex')}
          >
            {[0, 1].map((copy) => (
              <div key={copy} className="flex gap-gutter-md pr-gutter-md lg:flex-col lg:gap-gutter-lg lg:pr-0 lg:pb-gutter-lg">
                {data
                  ? items.map((product, position) => <Tile key={position} product={product} />)
                  : Array.from({ length: 4 }, (_, position) => (
                      <div key={position} className={cn(tile, 'h-[164px] bg-pure-white/10 sm:h-[228px] lg:h-60')} />
                    ))}
              </div>
            ))}
          </div>
        ))}
      </div>
      <span data-float="1" className="pointer-events-none absolute top-12 -left-gutter-xl hidden items-center gap-gutter-sm rounded-full bg-gold-accent px-gutter-lg py-gutter-sm font-label text-label-lg text-on-gold-accent shadow-md lg:flex">
        <FileText className="size-4" />
        Devis avant commande
      </span>
      <span data-float="2" className="pointer-events-none absolute right-gutter-lg bottom-14 hidden items-center gap-gutter-sm rounded-full bg-express-orange px-gutter-lg py-gutter-sm font-label text-label-lg text-on-express-orange shadow-md lg:flex">
        <Plane className="size-4" />
        Avion ou bateau
      </span>
    </div>
  )
}

export function HomeHero() {
  const [paused, setPaused] = useState(false)

  return (
    <section className="home-hero relative overflow-hidden bg-primary-navy text-on-primary-navy" data-paused={paused}>
      <PageContainer className="grid grid-cols-1 items-center gap-gutter-xl py-gutter-2xl lg:grid-cols-2 lg:gap-section lg:py-0">
        <div className="relative z-10 flex min-w-0 flex-col gap-gutter-xl">
          <h1 className="font-display text-display-lg-mobile md:text-display-lg">
            Tout ce dont votre <span className="sr-only">business</span>
            <span className="inline-grid text-express-orange" aria-hidden="true">
              {words.map((word, index) => (
                <span key={word} data-word={index} style={{ '--rang': index } as CSSProperties} className="col-start-1 row-start-1">
                  {word}
                </span>
              ))}
            </span>{' '}
            <span className="block text-balance">a besoin, directement depuis la Chine.</span>
          </h1>
          <p className="max-w-prose text-body-md text-pretty text-primary-navy-container">
            Commandez en gros ou au détail et faites-vous accompagner pour votre approvisionnement en RDC.
          </p>
          <div className="flex flex-wrap gap-gutter-md">
            <Link to="/catalogue" className={buttonClass('primary', 'min-h-11')}>
              Explorer les produits
              <ArrowRight className="size-4" aria-hidden="true" />
            </Link>
            <Link to="/grossistes" className={buttonClass('outline', 'min-h-11')}>Achat en gros</Link>
          </div>
          <ul className="flex flex-wrap gap-x-gutter-xl gap-y-gutter-sm border-t border-pure-white/20 pt-gutter-md">
            {['Devis avant commande', 'Transport calculé séparément', 'Particuliers et grossistes'].map((text) => (
              <li key={text} className="flex items-center gap-gutter-sm">
                <CircleCheck className="size-5 text-gold-accent" aria-hidden="true" />
                {text}
              </li>
            ))}
          </ul>
        </div>
        <ProductWall />
      </PageContainer>
      <PauseButton paused={paused} onToggle={() => setPaused(!paused)} className="top-gutter-xs right-gutter-xs z-20" />
    </section>
  )
}
