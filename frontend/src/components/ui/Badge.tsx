import type { ReactNode } from 'react'
import { cn } from '@/utils/cn'

const tones = {
  success: 'bg-success-container text-on-success-container',
  warning: 'bg-gold-container text-on-gold-container',
  error: 'bg-error-container text-on-error-container',
  accent: 'bg-express-orange-container text-on-express-orange-container',
  muted: 'bg-soft-gray text-light-on-surface-variant',
  neutral: 'bg-primary-navy-container text-on-primary-navy-container',
} as const

export function Badge({ tone = 'neutral', children }: { tone?: keyof typeof tones; children: ReactNode }) {
  return (
    <span className={cn('rounded px-gutter-sm py-gutter-xs font-label text-label-sm', tones[tone])}>{children}</span>
  )
}
