import { MessageCircle } from 'lucide-react'
import { useId, useState } from 'react'
import { buttonClass } from '@/components/ui/buttonClass'
import { Card } from '@/components/ui/Card'
import { usePageMeta } from '@/hooks/usePageMeta'
import { matches } from '@/utils/matches'
import { Faq } from '../components/Faq'
import { PageContainer } from '@/components/shared/PageContainer'
import { useContact } from '../hooks/queries'
import { mainQuestions, otherQuestions } from '../questions'
import { whatsappUrl } from '../whatsapp'

const questions = [...mainQuestions, ...otherQuestions]

export function HelpPage() {
  usePageMeta({ title: 'Aide', description: 'Prix, devis, paiement et transport : les réponses aux questions fréquentes sur l’achat en Chine depuis la RDC.' })
  const { data: contact } = useContact()
  const searchId = useId()
  const [search, setSearch] = useState('')
  const found = questions.filter(({ question, answer }) => matches(search, question, answer))

  return (
    <PageContainer className="max-w-3xl py-gutter-xl md:py-section">
      <header className="mb-gutter-xl rounded-md bg-primary-navy p-gutter-lg text-on-primary-navy sm:p-gutter-2xl">
        <h1 className="font-headline text-headline-md md:text-headline-lg">Comment pouvons-nous vous aider ?</h1>
        <p className="mt-gutter-xs text-primary-navy-container">Prix, devis, paiement et transport.</p>
        <label htmlFor={searchId} className="mt-gutter-lg mb-gutter-xs block font-label text-label-md">Rechercher une question</label>
        <input
          id={searchId}
          type="search"
          value={search}
          onChange={(event) => setSearch(event.target.value)}
          placeholder="Transport, devis, paiement…"
          className="min-h-11 w-full rounded bg-pure-white px-gutter-md text-body-lg text-dark-text placeholder:text-secondary-text focus-visible:ring-2 focus-visible:ring-express-orange focus-visible:outline-none md:text-body-md"
        />
      </header>
      <h2 className="mb-gutter-md font-title text-title-lg text-primary-navy">Questions fréquentes</h2>
      {found.length > 0 && <Faq questions={found} />}
      <p role="status" className={found.length > 0 ? 'sr-only' : undefined}>
        {found.length > 0 ? `${found.length} question${found.length > 1 ? 's' : ''}` : 'Aucune question ne correspond. Essayez un autre mot.'}
      </p>
      {contact?.whatsapp && (
        <Card className="mt-gutter-xl flex flex-col items-start gap-gutter-lg p-gutter-xl sm:flex-row sm:items-center sm:justify-between">
          <p className="font-title text-title-lg text-primary-navy">Une autre question ?</p>
          <a href={whatsappUrl(contact.whatsapp, 'Bonjour, j’ai une question.')} target="_blank" rel="noreferrer" className={buttonClass('secondary', 'min-h-11')}>
            <MessageCircle className="size-4" aria-hidden="true" />
            Écrire sur WhatsApp
          </a>
        </Card>
      )}
    </PageContainer>
  )
}
