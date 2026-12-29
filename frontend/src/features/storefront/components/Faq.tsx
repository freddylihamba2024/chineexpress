import { ChevronDown } from 'lucide-react'

export interface Question {
  question: string
  answer: string
}

export function Faq({ questions }: { questions: Question[] }) {
  return (
    <div className="divide-y divide-border-subtle rounded-md border border-border-subtle bg-pure-white">
      {questions.map(({ question, answer }) => (
        <details key={question} className="group">
          <summary className="flex cursor-pointer list-none items-center justify-between gap-gutter-lg p-gutter-lg font-title text-title-md text-dark-text focus-visible:ring-2 focus-visible:ring-primary-navy focus-visible:outline-none focus-visible:ring-inset [&::-webkit-details-marker]:hidden">
            {question}
            <ChevronDown className="size-5 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true" />
          </summary>
          <p className="px-gutter-lg pb-gutter-lg text-pretty text-light-on-surface-variant">{answer}</p>
        </details>
      ))}
    </div>
  )
}
