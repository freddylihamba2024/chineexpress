import { Minus, Plus } from 'lucide-react'
import { useState } from 'react'
import { MAX_QUANTITY } from '@/store/cart'

interface QuantityInputProps {
  label: string
  value: number
  minimum: number
  onChange: (quantity: number) => void
}

const button =
  'flex size-11 items-center justify-center text-primary-navy hover:bg-soft-gray disabled:opacity-40 focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset'

export function QuantityInput({ label, value, minimum, onChange }: QuantityInputProps) {
  // Texte en cours de saisie : le minimum n'est appliqué qu'en quittant le champ.
  const [draft, setDraft] = useState<string | null>(null)
  const clamp = (quantity: number) => Math.min(MAX_QUANTITY, Math.max(minimum, Math.trunc(quantity) || minimum))

  function commit() {
    if (draft !== null) onChange(clamp(Number(draft)))
    setDraft(null)
  }

  return (
    <div role="group" aria-label={label} className="flex w-fit items-center overflow-hidden rounded border border-border-subtle bg-pure-white">
      <button type="button" aria-label="Diminuer" className={button} disabled={value <= minimum} onClick={() => onChange(clamp(value - 1))}>
        <Minus className="size-4" aria-hidden="true" />
      </button>
      <input
        aria-label={label}
        inputMode="numeric"
        value={draft ?? value}
        onChange={(event) => setDraft(event.target.value.replace(/\D/g, '').slice(0, 7))}
        onFocus={(event) => event.target.select()}
        onBlur={commit}
        onKeyDown={(event) => {
          if (event.key === 'Enter') {
            event.preventDefault()
            commit()
          }
        }}
        className="h-11 w-16 border-x border-border-subtle text-center text-body-lg tabular-nums focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset"
      />
      <button type="button" aria-label="Augmenter" className={button} disabled={value >= MAX_QUANTITY} onClick={() => onChange(clamp(value + 1))}>
        <Plus className="size-4" aria-hidden="true" />
      </button>
    </div>
  )
}
