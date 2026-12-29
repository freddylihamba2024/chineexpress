import { Link } from 'react-router'
import { ProductImage } from '@/components/shared/ProductImage'
import { toCents } from '@/utils/money'
import type { ProductCard } from '../types'
import { Price, PriceRange } from './Price'

export function ProductCardItem({ product }: { product: ProductCard }) {
  const { price_from, wholesale_price, minimum_order_quantity } = product
  const minimum = minimum_order_quantity ?? 1

  return (
    <article className="group relative flex flex-col overflow-hidden rounded border border-border-subtle bg-pure-white transition-shadow focus-within:ring-2 focus-within:ring-primary-navy hover:shadow-md">
      <div className="overflow-hidden">
        <ProductImage url={product.image_url} alt="" className="motion-safe:transition-transform motion-safe:duration-300 motion-safe:group-hover:scale-105" />
      </div>
      <div className="flex flex-1 flex-col p-gutter-sm md:p-gutter-md">
        {/* Toujours deux lignes : les prix restent alignés d'une carte à l'autre. */}
        <h3 className="line-clamp-2 min-h-10 text-body-md break-words text-dark-text group-hover:underline">
          {/* Le lien couvre toute la carte. */}
          <Link to={`/produits/${product.slug}`} className="outline-none after:absolute after:inset-0">
            {product.name}
          </Link>
        </h3>
        <p className="mt-gutter-xs text-title-lg font-bold text-dark-text">
          {price_from === null ? (
            'Prix sur devis'
          ) : wholesale_price === null ? (
            <Price cents={toCents(price_from)} />
          ) : (
            <PriceRange low={toCents(wholesale_price)} high={toCents(price_from)} />
          )}
        </p>
        <p className="mt-gutter-xs text-body-sm text-light-on-surface-variant">
          {product.available ? `Min. ${minimum} pièce${minimum > 1 ? 's' : ''}` : 'Disponibilité sur demande'}
        </p>
      </div>
    </article>
  )
}
