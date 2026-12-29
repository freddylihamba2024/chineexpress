import { Paperclip, X } from 'lucide-react'
import { useState } from 'react'
import { buttonClass } from '@/components/ui/buttonClass'

const MAX_BYTES = 8 * 1024 * 1024

interface FilePickerProps {
  label: string
  file: File | null
  onChange: (file: File | null) => void
  error?: string | undefined
  disabled?: boolean
}

/** Image ou PDF de 8 Mo au plus, comme l'API. */
export function FilePicker({ label, file, onChange, error, disabled = false }: FilePickerProps) {
  const [tooLarge, setTooLarge] = useState(false)
  const message = tooLarge ? 'Fichier trop lourd : 8 Mo au plus.' : error

  return (
    <div className="min-w-0">
      <div className="flex flex-wrap items-center gap-gutter-sm">
        <label className={buttonClass('outline', 'min-h-11 cursor-pointer has-disabled:opacity-60 has-focus-visible:ring-2 has-focus-visible:ring-primary-navy')}>
          <Paperclip className="size-4" aria-hidden="true" />
          {label}
          <input
            type="file"
            className="sr-only"
            accept="image/jpeg,image/png,image/webp,application/pdf"
            disabled={disabled}
            onChange={(event) => {
              const next = event.target.files?.[0]
              // Permet de choisir à nouveau le même fichier après une erreur.
              event.target.value = ''
              if (!next) return
              setTooLarge(next.size > MAX_BYTES)
              if (next.size <= MAX_BYTES) onChange(next)
            }}
          />
        </label>
        {file && (
          <span className="flex min-w-0 items-center gap-gutter-xs">
            <span className="min-w-0 break-all">{file.name}</span>
            <button
              type="button"
              aria-label={`Retirer ${file.name}`}
              disabled={disabled}
              onClick={() => onChange(null)}
              className="flex size-11 shrink-0 items-center justify-center rounded hover:bg-soft-gray focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none"
            >
              <X className="size-4" aria-hidden="true" />
            </button>
          </span>
        )}
      </div>
      {message && <p role="alert" className="mt-gutter-xs text-body-sm text-error">{message}</p>}
    </div>
  )
}
