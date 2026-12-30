import { Link } from 'react-router'
import { PageContainer } from '@/components/shared/PageContainer'
import { usePageMeta } from '@/hooks/usePageMeta'
import { useContact } from '../hooks/queries'
import { LEGAL_UPDATED, type LegalSection } from '../legal'
import { whatsappUrl } from '../whatsapp'

interface LegalPageProps {
  title: string
  description: string
  sections: LegalSection[]
}

const link = 'text-express-orange-text underline'

export function LegalPage({ title, description, sections }: LegalPageProps) {
  usePageMeta({ title, description })
  const { data: contact } = useContact()

  return (
    <PageContainer className="max-w-3xl py-gutter-xl md:py-section">
      <h1 className="font-headline text-headline-md text-primary-navy md:text-headline-lg">{title}</h1>
      <p className="mt-gutter-xs text-body-sm text-light-on-surface-variant">Mise à jour : {LEGAL_UPDATED}</p>
      {sections.map((section) => (
        <section key={section.title} className="mt-gutter-xl flex flex-col gap-gutter-sm text-pretty">
          <h2 className="font-title text-title-lg text-primary-navy">{section.title}</h2>
          {section.paragraphs?.map((text) => <p key={text}>{text}</p>)}
          {section.items && (
            <ul className="flex list-disc flex-col gap-gutter-xs pl-gutter-xl">
              {section.items.map((text) => <li key={text}>{text}</li>)}
            </ul>
          )}
        </section>
      ))}
      <section className="mt-gutter-xl flex flex-col gap-gutter-sm">
        <h2 className="font-title text-title-lg text-primary-navy">Nous écrire</h2>
        <p>
          Depuis <Link to="/compte/messages/nouveau" className={link}>votre compte</Link>
          {contact?.whatsapp && <>, sur <a href={whatsappUrl(contact.whatsapp, 'Bonjour, j’ai une question.')} target="_blank" rel="noreferrer" className={link}>WhatsApp</a></>}
          {contact?.email && <>, par e-mail à <a href={`mailto:${contact.email}`} className={link}>{contact.email}</a></>}.
        </p>
      </section>
    </PageContainer>
  )
}
