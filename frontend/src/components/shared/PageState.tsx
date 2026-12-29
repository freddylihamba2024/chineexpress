import { Link } from 'react-router'
import { LoadError, Notice } from '@/components/shared/Notice'
import { buttonClass } from '@/components/ui/buttonClass'
import { ApiError } from '@/services/apiError'

interface PageStateProps {
  error: unknown
  onRetry: () => unknown
  back: { to: string; label: string }
}

/** Chargement, dossier introuvable ou erreur d'une page de détail. */
export function PageState({ error, onRetry, back }: PageStateProps) {
  if (error instanceof ApiError && error.status === 404) {
    return (
      <Notice title="Dossier introuvable">
        <Link to={back.to} className={buttonClass('secondary')}>{back.label}</Link>
      </Notice>
    )
  }

  return error ? <LoadError error={error} onRetry={onRetry} /> : <p role="status">Chargement…</p>
}
