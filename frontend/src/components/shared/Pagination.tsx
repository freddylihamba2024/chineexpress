import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Link } from 'react-router'
import { buttonClass } from '@/components/ui/buttonClass'
import { cn } from '@/utils/cn'

interface PaginationProps {
  page: number
  pages: number
  link: (page: number) => string
  /** Dans une carte, sous une liste de l'administration. */
  boxed?: boolean
}

export function Pagination({ page, pages, link, boxed = false }: PaginationProps) {
  if (pages <= 1) return null
  // Au-delà, la liste des numéros ne tiendrait plus sur une ligne.
  const numbered = !boxed && pages <= 7

  return (
    <nav aria-label="Pagination" className={cn('flex items-center', boxed ? 'gap-gutter-sm mt-gutter-lg justify-between rounded-md border border-border-subtle bg-pure-white px-gutter-lg py-gutter-md' : 'gap-gutter-lg mt-gutter-2xl justify-center')}>
      {page > 1 ? (
        <Link to={link(page - 1)} rel="prev" className={buttonClass('outline', 'min-h-11')}>
          <ChevronLeft className="size-4" aria-hidden="true" />
          Précédent
        </Link>
      ) : (
        boxed && <span className="w-28 shrink-0" />
      )}
      <span className={cn('whitespace-nowrap tabular-nums', numbered && 'sm:sr-only')}><span className={cn(boxed && 'max-sm:sr-only')}>Page </span>{page} sur {pages}</span>
      {numbered && (
        <ul className="hidden gap-gutter-xs sm:flex">
          {Array.from({ length: pages }, (_, index) => index + 1).map((number) => (
            <li key={number}>
              <Link
                to={link(number)}
                aria-label={`Page ${number}`}
                aria-current={number === page ? 'page' : undefined}
                className={buttonClass(number === page ? 'secondary' : 'outline', 'min-h-11 min-w-11 px-gutter-sm tabular-nums')}
              >
                {number}
              </Link>
            </li>
          ))}
        </ul>
      )}
      {page < pages ? (
        <Link to={link(page + 1)} rel="next" className={buttonClass('outline', 'min-h-11')}>
          Suivant
          <ChevronRight className="size-4" aria-hidden="true" />
        </Link>
      ) : (
        boxed && <span className="w-28 shrink-0" />
      )}
    </nav>
  )
}
