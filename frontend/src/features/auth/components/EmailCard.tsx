import { sendEmailCode, verifyEmail } from '../api/profile'
import type { CurrentUser } from '../types'
import { ContactCodeCard } from './ContactCodeCard'

/** Rien à vérifier sans adresse : elle s'ajoute dans « Mes informations ». */
export function EmailCard({ user, narrow }: { user: CurrentUser; narrow?: boolean }) {
  if (!user.email) return null

  return (
    <ContactCodeCard
      // Une nouvelle adresse demande un nouveau code.
      key={user.email}
      title="E-mail"
      label="Adresse"
      value={user.email}
      verified={user.email_verified}
      sendLabel="Recevoir un code par e-mail"
      onSend={sendEmailCode}
      onVerify={verifyEmail}
      help="Le code est valable 15 minutes. Regardez aussi dans vos courriers indésirables."
      narrow={narrow}
    />
  )
}
