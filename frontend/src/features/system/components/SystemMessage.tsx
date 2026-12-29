import type { LucideIcon } from 'lucide-react'
import type { ReactNode } from 'react'
import { Logo } from '@/components/shared/Logo'
import { Card } from '@/components/ui/Card'
import { cn } from '@/utils/cn'

interface SystemMessageProps {
  icon: LucideIcon
  tone: 'neutral' | 'accent'
  title: string
  text: string
  /** Boutons : que faire maintenant. */
  children: ReactNode
}

/** Page introuvable ou en panne : une carte centrée, hors du menu du site. */
export function SystemMessage({ icon: Icon, tone, title, text, children }: SystemMessageProps) {
  return (
    <main className="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-gutter-xl px-page-margin-mobile py-section">
      <Logo />
      <Card className="flex w-full flex-col items-center gap-gutter-lg p-gutter-xl text-center sm:p-gutter-2xl">
        <span
          className={cn(
            'flex size-16 items-center justify-center rounded-md',
            tone === 'accent' ? 'bg-express-orange-container text-on-express-orange-container' : 'bg-primary-navy-container text-on-primary-navy-container',
          )}
          aria-hidden="true"
        >
          <Icon className="size-8" />
        </span>
        <h1 className="font-headline text-headline-md text-primary-navy">{title}</h1>
        <p className="text-pretty text-light-on-surface-variant">{text}</p>
        <div className="flex w-full flex-col justify-center gap-gutter-md sm:flex-row">{children}</div>
      </Card>
    </main>
  )
}
