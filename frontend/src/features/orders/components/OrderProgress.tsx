import { Check } from 'lucide-react'
import { Card } from '@/components/ui/Card'
import { cn } from '@/utils/cn'
import { formatDate } from '@/utils/date'
import type { Step } from '../steps'

const circles = {
  done: 'bg-success-container text-on-success-container',
  current: 'bg-express-orange text-on-express-orange',
  todo: 'border border-border-subtle bg-soft-gray text-light-on-surface-variant',
}

export function OrderProgress({ steps }: { steps: Step[] }) {
  return (
    <Card className="p-gutter-xl">
      <h2 className="font-headline text-headline-sm text-primary-navy">Parcours Chine → RDC</h2>
      <ol className="mt-gutter-lg flex flex-col gap-gutter-lg">
        {steps.map(({ label, state, date }, index) => (
          <li key={label} aria-current={state === 'current' ? 'step' : undefined} className="flex items-center gap-gutter-md">
            <span className={cn('flex size-8 shrink-0 items-center justify-center rounded-full font-label text-label-md', circles[state])}>
              {state === 'done' ? <Check className="size-4" aria-hidden="true" /> : index + 1}
            </span>
            <span className="min-w-0">
              <span className={cn('block font-title text-title-md', state === 'current' && 'text-express-orange-text', state === 'todo' && 'text-light-on-surface-variant')}>
                {label}
                {state === 'done' && <span className="sr-only"> (faite)</span>}
              </span>
              {date && <span className="text-body-sm text-light-on-surface-variant">{formatDate(date)}</span>}
            </span>
          </li>
        ))}
      </ol>
    </Card>
  )
}
