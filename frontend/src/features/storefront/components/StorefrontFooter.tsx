import { Link } from 'react-router'
import { Logo } from '@/components/shared/Logo'
import { useContact } from '../hooks/queries'
import { whatsappUrl } from '../whatsapp'
import { PageContainer } from '@/components/shared/PageContainer'

const YEAR = new Date().getFullYear()

const links = [
  ['/catalogue', 'Catalogue'],
  ['/grossistes', 'Grossistes'],
  ['/calculateur-fret', 'Calculateur de fret'],
  ['/aide', 'Aide'],
  ['/conditions', 'Conditions d’utilisation'],
  ['/confidentialite', 'Confidentialité'],
] as const

export function StorefrontFooter() {
  const { data: contact } = useContact()

  return (
    <footer className="bg-primary-navy pb-16 text-on-primary-navy md:pb-0">
      <PageContainer className="grid gap-gutter-2xl py-section md:grid-cols-3">
        <div className="flex flex-col gap-gutter-md">
          <Logo inverted className="self-start" />
          <p className="max-w-sm text-primary-navy-container">
            Sourcing et approvisionnement depuis la Chine, pour les particuliers et les commerçants de la RDC.
          </p>
        </div>
        <nav aria-label="Informations">
          <ul className="flex flex-col gap-gutter-sm">
            {links.map(([to, label]) => (
              <li key={to}>
                <Link to={to} className="hover:text-gold-accent hover:underline">
                  {label}
                </Link>
              </li>
            ))}
          </ul>
        </nav>
        {contact && (
          <address className="flex flex-col gap-gutter-sm break-words not-italic">
            {contact.whatsapp && (
              <a href={whatsappUrl(contact.whatsapp, 'Bonjour Chine Express RDC')} target="_blank" rel="noreferrer" className="hover:underline">
                WhatsApp : {contact.whatsapp}
              </a>
            )}
            {contact.phone && <a href={`tel:${contact.phone.replace(/[^\d+]/g, '')}`} className="hover:underline">Téléphone : {contact.phone}</a>}
            {contact.email && <a href={`mailto:${contact.email}`} className="hover:underline">{contact.email}</a>}
            {contact.address && <span>{contact.address}</span>}
          </address>
        )}
      </PageContainer>
      <PageContainer className="border-t border-primary-navy-hover py-gutter-lg text-body-sm text-primary-navy-container">
        © {YEAR} Chine Express RDC. Prix indicatifs, confirmés dans le devis.
      </PageContainer>
    </footer>
  )
}
