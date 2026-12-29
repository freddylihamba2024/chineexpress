import { RefreshCw } from 'lucide-react'
import { Link } from 'react-router'
import { Logo } from '@/components/shared/Logo'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { useHealth } from '../hooks/useHealth'

function StatusRow({ label, text, up }: { label: string; text: string; up: boolean | null }) {
  return (
    <li className="flex items-center justify-between gap-gutter-lg py-gutter-md">
      <div className="min-w-0">
        <p className="font-title text-title-md text-primary-navy">{label}</p>
        <p className="text-body-sm text-light-on-surface-variant">{text}</p>
      </div>
      {up === null ? (
        <Badge>Vérification…</Badge>
      ) : (
        <Badge tone={up ? 'success' : 'error'}>{up ? 'Opérationnel' : 'Indisponible'}</Badge>
      )}
    </li>
  )
}

/** Contrôle technique, sans lien depuis le site. */
export function StatusPage() {
  const { data, isPending, isError, isFetching, refetch } = useHealth()

  return (
    <main className="mx-auto flex min-h-screen max-w-lg flex-col justify-center gap-gutter-xl px-page-margin-mobile py-section">
      <Logo />
      <Card className="p-gutter-xl">
        <h1 className="font-headline text-headline-md text-primary-navy">État du service</h1>
        <ul className="my-gutter-md divide-y divide-border-subtle">
          <StatusRow label="API" text="Répond aux demandes du site et de l’extension." up={isPending ? null : !isError} />
          <StatusRow label="Base de données" text="Garde les comptes, les commandes et les paiements." up={isPending ? null : data?.database === 'up'} />
        </ul>
        <Button variant="secondary" className="w-full" disabled={isFetching} onClick={() => void refetch()}>
          <RefreshCw className="size-4" aria-hidden="true" />
          Vérifier à nouveau
        </Button>
      </Card>
      <Link to="/connexion" className="text-center font-label text-label-lg text-express-orange-text underline">
        Se connecter ou créer un compte
      </Link>
    </main>
  )
}
