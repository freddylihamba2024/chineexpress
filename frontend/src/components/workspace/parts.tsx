import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { BackLink } from '@/components/shared/BackLink'
import { ProductImage } from '@/components/shared/ProductImage'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import type { Status } from '@/constants/statuses'
import type { Address } from '@/types/address'
import { cn } from '@/utils/cn'
import { formatDateTime } from '@/utils/date'

export function StatusBadge({ of, value }: { of: Record<string, Status>; value: string }) {
  return <Badge tone={of[value]?.tone ?? 'muted'}>{of[value]?.label ?? value}</Badge>
}

interface PageHeadProps {
  title: string
  back?: { to: string; label: string }
  badge?: ReactNode
  /** Ligne d'informations sous le titre. */
  meta?: ReactNode
  /** Titre sans carte, pour les tableaux de bord. */
  plain?: boolean
  children?: ReactNode
}

export function PageHead({ title, back, badge, meta, plain = false, children }: PageHeadProps) {
  return (
    <header className="mb-gutter-lg">
      {back && <BackLink to={back.to}>{back.label}</BackLink>}
      <div className={cn('flex flex-wrap items-center justify-between gap-gutter-md', !plain && 'rounded-md border border-border-subtle bg-pure-white p-gutter-lg sm:p-gutter-xl', back && 'mt-gutter-xs')}>
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-x-gutter-md gap-y-gutter-xs">
            <h1 className="font-headline text-headline-md break-words text-primary-navy">{title}</h1>
            {badge}
          </div>
          {meta && <div className="mt-gutter-xs text-light-on-surface-variant [&_a]:py-3.5">{meta}</div>}
        </div>
        {children && <div className="flex flex-wrap gap-gutter-sm max-sm:w-full max-sm:*:grow">{children}</div>}
      </div>
    </header>
  )
}

interface PanelProps {
  title: string
  help?: string
  /** Contenu que le client ne voit jamais : l'aide ressort en orange. */
  confidential?: boolean
  /** Bouton à droite du titre ; un formulaire ouvert passe dessous, sur toute la largeur. */
  action?: ReactNode
  children?: ReactNode
  className?: string
}

export function Panel({ title, help, confidential = false, action, children, className }: PanelProps) {
  return (
    <Card className={cn('min-w-0 p-gutter-lg sm:p-gutter-xl', className)}>
      <section>
        <div className="flex flex-wrap items-center justify-between gap-gutter-md">
          <div className="min-w-0">
            <h2 className="font-title text-title-lg text-primary-navy">{title}</h2>
            {help && <p className={cn('mt-gutter-xs', confidential ? 'text-express-orange-text' : 'text-light-on-surface-variant')}>{help}</p>}
          </div>
          {action}
        </div>
        <div className="mt-gutter-md">{children}</div>
      </section>
    </Card>
  )
}

interface ColumnsProps {
  children: ReactNode
  aside: ReactNode
  /** Résumé : en premier sur mobile, en haut à droite sur grand écran. */
  summary?: ReactNode
}

/** Deux colonnes sur grand écran : le dossier, et les actions ou montants à droite. */
export function Columns({ children, aside, summary }: ColumnsProps) {
  const column = 'flex min-w-0 flex-col gap-gutter-lg'

  return (
    <div className={cn('grid items-start gap-gutter-lg xl:grid-cols-[1fr_360px]', summary && 'xl:grid-rows-[auto_1fr]')}>
      {summary && <div className={cn(column, 'xl:col-start-2')}>{summary}</div>}
      <div className={cn(column, summary && 'xl:col-start-1 xl:row-span-2 xl:row-start-1')}>{children}</div>
      <div className={column}>{aside}</div>
    </div>
  )
}

const emphasis = {
  total: 'border-t border-border-subtle pt-gutter-sm font-semibold text-primary-navy',
  due: 'font-semibold text-express-orange-text',
  negative: 'text-error',
} as const

type Fact = [label: string, value: ReactNode, look?: keyof typeof emphasis | false]

/** Libellé et valeur ; une ligne sans valeur n'est pas affichée. */
export function Facts({ rows }: { rows: Fact[] }) {
  const known = rows.filter(([, value]) => value !== null && value !== undefined && value !== '' && value !== false)

  return (
    <dl className="flex flex-col gap-gutter-sm">
      {known.map(([label, value, look]) => (
        <div key={label} className={cn('flex justify-between gap-gutter-lg', look && emphasis[look])}>
          <dt className={look ? undefined : 'text-light-on-surface-variant'}>{label}</dt>
          <dd className="min-w-0 text-right break-words tabular-nums">{value}</dd>
        </div>
      ))}
    </dl>
  )
}

/** Fiche en lecture : libellé au-dessus de la valeur, sur deux colonnes. */
export function FactGrid({ rows }: { rows: [label: string, value: ReactNode][] }) {
  return (
    <dl className="grid gap-gutter-lg sm:grid-cols-2">
      {rows.filter(([, value]) => value !== null && value !== undefined && value !== '' && value !== false).map(([label, value]) => (
        <div key={label} className="min-w-0">
          <dt className="text-body-sm text-light-on-surface-variant">{label}</dt>
          <dd className="break-words">{value}</dd>
        </div>
      ))}
    </dl>
  )
}

/** Lignes séparées par un filet, dans une carte ; « flush » : la carte existe déjà (Panel). */
export function RowList({ flush = false, children }: { flush?: boolean; children: ReactNode }) {
  return <ul className={cn('divide-y divide-border-subtle', flush ? '[&>li]:px-0' : 'rounded-md border border-border-subtle bg-pure-white')}>{children}</ul>
}

interface RowCardProps {
  to?: string
  title: string
  /** Article ou sujet, à la suite du titre. */
  detail?: string | null | false
  /** Point à régler, en orange après les autres informations. */
  alert?: string | false
  /** undefined : liste sans image. */
  image?: string | null
  lines?: (string | null | undefined | false)[]
  badges?: ReactNode
  /** Montant ou date, à droite. */
  end?: ReactNode
  /** Dossier terminé. */
  muted?: boolean
  /** Boutons, à droite ; un formulaire ouvert passe dessous, sur toute la largeur. */
  children?: ReactNode
}

/** Ligne d'une liste (RowList) ; toute la ligne ouvre le dossier. */
export function RowCard({ to, title, detail, alert, image, lines = [], badges, end, muted = false, children }: RowCardProps) {
  const text = lines.filter(Boolean).join(' · ')

  return (
    <li className={cn('relative p-gutter-lg first:rounded-t-md last:rounded-b-md', muted && 'bg-soft-gray', to && 'hover:bg-soft-gray')}>
      <div className="flex flex-wrap items-start gap-x-gutter-lg gap-y-gutter-sm sm:items-center">
        {image !== undefined && <div className="size-14 shrink-0 overflow-hidden rounded border border-border-subtle"><ProductImage url={image} alt="" /></div>}
        {/* Mobile : avec un montant et un badge, le texte garde sa place et le badge passe dessous. */}
        <div className={cn('min-w-0 flex-1 sm:basis-64', end && badges ? 'basis-52' : 'basis-40')}>
          <p className="break-words">
            {to ? <Link to={to} className="font-title text-title-md text-primary-navy after:absolute after:inset-0">{title}</Link> : <span className="font-title text-title-md text-primary-navy">{title}</span>}
            {detail && <span className="text-body-md"> · {detail}</span>}
          </p>
          {(text || alert) && (
            <p className="mt-gutter-xs line-clamp-3 text-body-sm break-words text-light-on-surface-variant sm:line-clamp-2">
              {text}
              {alert && <strong className="text-express-orange-text">{text && ' · '}{alert}</strong>}
            </p>
          )}
        </div>
        {end && <div className="font-title text-title-md text-primary-navy tabular-nums">{end}</div>}
        {badges && <div className="flex flex-wrap gap-gutter-xs">{badges}</div>}
        {/* Au-dessus du lien qui couvre la ligne. */}
        {children && <div className="contents *:relative *:self-center max-sm:*:grow">{children}</div>}
      </div>
    </li>
  )
}

export function Timeline({ entries }: { entries: { title: string; date: string; by?: string | null | undefined; text?: string | null | undefined }[] }) {
  return (
    <ol className="flex flex-col gap-gutter-md border-l-2 border-border-subtle pl-gutter-lg">
      {entries.map(({ title, date, by, text }, index) => (
        <li key={index}>
          <p className="font-semibold">{title}</p>
          <p className="text-body-sm text-light-on-surface-variant">{[formatDateTime(date), by].filter(Boolean).join(' · ')}</p>
          {text && <p className="break-words whitespace-pre-line">{text}</p>}
        </li>
      ))}
    </ol>
  )
}

export function AddressText({ address }: { address: Address | null }) {
  if (!address) return <p className="text-light-on-surface-variant">Aucune adresse.</p>

  return (
    <div className="break-words">
      <p className="font-semibold">{address.recipient_name}, {address.recipient_phone}</p>
      <p>{[address.address_line1, address.address_line2, address.landmark, address.city, address.province].filter(Boolean).join(', ')}</p>
    </div>
  )
}
