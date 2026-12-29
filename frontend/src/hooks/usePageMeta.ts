import { useEffect } from 'react'

interface PageMeta {
  title: string
  description?: string | undefined
  /** Page sans intérêt pour un moteur de recherche. */
  noindex?: boolean
}

function setTag(selector: string, create: () => HTMLElement, attribute: string, value: string | undefined) {
  const existing = document.head.querySelector<HTMLElement>(selector)
  if (value === undefined) {
    existing?.remove()
    return
  }
  const tag = existing ?? document.head.appendChild(create())
  tag.setAttribute(attribute, value)
}

function metaTag(name: string) {
  const tag = document.createElement('meta')
  tag.setAttribute('name', name)
  return tag
}

function canonicalTag() {
  const tag = document.createElement('link')
  tag.setAttribute('rel', 'canonical')
  return tag
}

/** Titre et description de la page courante. Les aperçus WhatsApp des produits sont écrits par le serveur. */
export function usePageMeta({ title, description, noindex = false }: PageMeta): void {
  useEffect(() => {
    document.title = `${title} | Chine Express RDC`
    setTag('meta[name="description"]', () => metaTag('description'), 'content', description)
    setTag('meta[name="robots"]', () => metaTag('robots'), 'content', noindex ? 'noindex' : undefined)

    // Seule la catégorie distingue deux pages : tri, filtres et pagination ne créent pas de doublon.
    const url = new URL(window.location.pathname, window.location.origin)
    const category = new URLSearchParams(window.location.search).get('categorie')
    if (category) url.searchParams.set('categorie', category)
    setTag('link[rel="canonical"]', canonicalTag, 'href', url.href)
  })
}
