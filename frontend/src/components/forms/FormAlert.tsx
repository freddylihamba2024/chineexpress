import type { ReactNode } from 'react'

export function FormAlert({ children }: { children: ReactNode }) {
  return (
    <p role="alert" className="rounded bg-error-container p-gutter-md text-body-md text-on-error-container">
      {children}
    </p>
  )
}
