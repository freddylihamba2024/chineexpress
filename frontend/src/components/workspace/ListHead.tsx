import type { ReactNode } from 'react'

interface ListHeadProps {
  title: string
  help?: string | undefined
  /** Boutons à droite du titre ; un formulaire ouvert passe dessous, sur toute la largeur. */
  actions?: ReactNode
  /** Recherche et filtres. */
  children?: ReactNode
}

/** En-tête d'une liste : titre, actions, recherche et filtres dans une seule carte. */
export function ListHead({ title, help, actions, children }: ListHeadProps) {
  return (
    <header className="mb-gutter-lg flex flex-col gap-gutter-lg rounded-md border border-border-subtle bg-pure-white p-gutter-lg sm:p-gutter-xl">
      <div className="flex flex-wrap items-center justify-between gap-gutter-md max-sm:[&>a]:w-full max-sm:[&>button]:w-full">
        <div className="min-w-0">
          <h1 className="font-headline text-headline-md break-words text-primary-navy">{title}</h1>
          {help && <p className="mt-gutter-xs text-light-on-surface-variant">{help}</p>}
        </div>
        {actions}
      </div>
      {children && <div className="grid gap-gutter-md sm:flex sm:flex-wrap sm:items-end">{children}</div>}
    </header>
  )
}
