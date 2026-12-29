import { ArrowLeft } from 'lucide-react'
import { Link } from 'react-router'

/** Retour à la liste, en haut d'une fiche. */
export function BackLink({ to, children }: { to: string; children: string }) {
  return (
    <Link to={to} className="flex min-h-11 w-fit items-center gap-gutter-sm font-label text-label-lg text-primary-navy hover:underline">
      <ArrowLeft className="size-4" aria-hidden="true" />
      {children}
    </Link>
  )
}
