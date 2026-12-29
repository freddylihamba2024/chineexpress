import type { ProductCard } from '../types'
import { ProductCardItem } from './ProductCardItem'

const grid = 'grid grid-cols-2 gap-gutter-sm md:grid-cols-3 md:gap-gutter-lg'

export function ProductGrid({ products, className = 'lg:grid-cols-4 xl:grid-cols-6' }: { products: ProductCard[]; className?: string }) {
  return (
    <ul className={`${grid} ${className}`}>
      {products.map((product) => (
        <li key={product.id} className="grid min-w-0">
          <ProductCardItem product={product} />
        </li>
      ))}
    </ul>
  )
}

export function ProductGridSkeleton({ count, className = 'lg:grid-cols-4 xl:grid-cols-6' }: { count: number; className?: string }) {
  return (
    <div role="status" className={`${grid} ${className}`}>
      <span className="sr-only">Chargement des produits…</span>
      {Array.from({ length: count }, (_, index) => (
        <div key={index} className="h-72 animate-pulse rounded bg-light-outline motion-reduce:animate-none" />
      ))}
    </div>
  )
}
