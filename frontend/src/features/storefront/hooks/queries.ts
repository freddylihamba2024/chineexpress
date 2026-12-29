import { keepPreviousData, queryOptions, useQuery } from '@tanstack/react-query'
import {
  getCategories,
  getContact,
  getFreightRates,
  getProduct,
  searchCatalog,
  type CatalogQuery,
} from '../api/storefront'

const TEN_MINUTES = 10 * 60_000

export const productQuery = (slug: string) =>
  queryOptions({ queryKey: ['catalog', 'product', slug], queryFn: () => getProduct(slug) })

export const useProduct = (slug: string) => useQuery(productQuery(slug))

export const useCatalog = (query: CatalogQuery) =>
  useQuery({
    queryKey: ['catalog', 'search', query],
    queryFn: () => searchCatalog(query),
    placeholderData: keepPreviousData,
  })

/** Partagé par le mur de l'accueil et « Nouveautés » : un seul appel. */
export const useNewProducts = () => useCatalog({ sort: 'newest', per_page: 12 })

export const useCategories = () =>
  useQuery({ queryKey: ['catalog', 'categories'], queryFn: getCategories, staleTime: TEN_MINUTES })

export const useContact = () =>
  useQuery({ queryKey: ['reference', 'contact'], queryFn: getContact, staleTime: TEN_MINUTES })

export const useFreightRates = () =>
  useQuery({ queryKey: ['freight', 'rates'], queryFn: getFreightRates, staleTime: TEN_MINUTES })
