import { sendPhoneCode, verifyPhone } from '../api/profile'
import type { CurrentUser } from '../types'
import { ContactCodeCard } from './ContactCodeCard'

export function PhoneCard({ user, help = 'Pour changer de numéro, écrivez à notre équipe.', narrow }: { user: CurrentUser; help?: string; narrow?: boolean }) {
  return (
    <ContactCodeCard
      title="Téléphone"
      label="Numéro"
      value={user.phone}
      verified={user.phone_verified}
      sendLabel="Recevoir un code sur WhatsApp"
      onSend={sendPhoneCode}
      onVerify={verifyPhone}
      help={help}
      narrow={narrow}
    />
  )
}
