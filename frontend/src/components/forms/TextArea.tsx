import { useId, type Ref, type TextareaHTMLAttributes } from 'react'
import { cn } from '@/utils/cn'

interface TextAreaProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
  label: string
  /** Libellé lu par les lecteurs d'écran, mais non affiché. */
  hideLabel?: boolean
  error?: string | undefined
  ref?: Ref<HTMLTextAreaElement>
}

export function TextArea({ label, hideLabel = false, error, className, ...props }: TextAreaProps) {
  const id = useId()

  return (
    <div>
      <label htmlFor={id} className={hideLabel ? 'sr-only' : 'mb-gutter-xs block font-label text-label-md text-dark-text'}>
        {label}
      </label>
      <textarea
        id={id}
        rows={4}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? `${id}-error` : undefined}
        className={cn(
          'w-full rounded border bg-pure-white p-gutter-md text-body-lg text-dark-text md:text-body-md',
          'placeholder:text-secondary-text focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none',
          error ? 'border-error' : 'border-border-subtle',
          className,
        )}
        {...props}
      />
      {error && (
        <p id={`${id}-error`} className="mt-gutter-xs text-body-sm text-error">
          {error}
        </p>
      )}
    </div>
  )
}
