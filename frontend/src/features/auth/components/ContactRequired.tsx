import { Link } from 'react-router'
import type { CurrentUser } from '../types'
import { EmailCard } from './EmailCard'
import { PhoneCard } from './PhoneCard'

/** Avant une demande de devis : un seul contact confirmé suffit. */
export function ContactRequired({ user }: { user: CurrentUser }) {
  return (
    <section aria-labelledby="contact-required" className="flex flex-col gap-gutter-lg">
      <div>
        <h2 id="contact-required" className="font-title text-title-lg text-primary-navy">Confirmez votre e-mail ou votre numéro</h2>
        <p className="text-light-on-surface-variant">Un seul des deux suffit. Nous pourrons ainsi vous envoyer votre devis. Votre panier est conservé.</p>
      </div>
      <EmailCard user={user} narrow />
      {!user.email && (
        <p>
          <Link to="/compte/profil" className="font-label text-label-lg text-express-orange-text hover:underline">Ajouter un e-mail à mon profil</Link>
        </p>
      )}
      <PhoneCard user={user} narrow />
    </section>
  )
}
