import { Link } from 'react-router'
import { Badge } from '@/components/ui/Badge'
import { ListPage } from '@/components/workspace/ListPage'
import { labelOptions } from '@/constants/statuses'
import { formatDateTime } from '@/utils/date'
import { describe, entities, fieldNames, recordUrl } from '../journal'
import type { LogEntry } from '../types'

const text = (value: unknown) => (value === null || value === undefined || value === '' ? '—' : typeof value === 'object' ? JSON.stringify(value) : String(value))

export function JournalPage() {
  return (
    <ListPage<LogEntry>
      title="Journal"
      help="Qui a fait quoi, et quand. Rien ne peut y être modifié."
      url="/admin/activity-logs"
      search="Personne, n° de dossier ou valeur"
      filters={[{ param: 'dossier', api: 'entity_type', label: 'Type de dossier', options: labelOptions(entities) }]}
      empty="Aucune activité"
      row={({ id, action, entity_type, entity_id, old_values, new_values, ip_address, created_at, user }) => {
        const url = recordUrl(entity_type, entity_id)
        const names = [...new Set([...Object.keys(old_values ?? {}), ...Object.keys(new_values ?? {})])].filter((name) => text(old_values?.[name]) !== text(new_values?.[name]))
        return (
          <li key={id} className="p-gutter-lg">
            <div className="flex flex-wrap items-center justify-between gap-gutter-sm">
              <p className="font-title text-title-md text-primary-navy">{describe(action, entity_type)}{url && <> <Link to={url} className="font-normal text-express-orange-text underline">n° {entity_id}</Link></>}</p>
              <Badge>{entities[entity_type] ?? entity_type}</Badge>
            </div>
            <p className="text-body-sm text-light-on-surface-variant">{[formatDateTime(created_at), user?.name ?? 'Système', ip_address].filter(Boolean).join(' · ')}</p>
            {names.length > 0 && (
              <details className="mt-gutter-xs">
                <summary className="flex min-h-11 cursor-pointer items-center text-express-orange-text">Voir le détail</summary>
                <dl className="flex flex-col gap-gutter-xs">
                  {names.map((name) => <div key={name}><dt className="inline font-semibold">{fieldNames[name] ?? name} : </dt><dd className="inline break-all">{old_values ? `${text(old_values[name])} → ` : ''}{text(new_values?.[name])}</dd></div>)}
                </dl>
              </details>
            )}
          </li>
        )
      }}
    />
  )
}
