import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyApiError } from '@/components/forms/applyApiError'
import { TextField } from '@/components/forms/TextField'
import { LoadError } from '@/components/shared/Notice'
import { getCompany, updateCompany, type Company } from '../api/profile'
import { sessionKey } from '../hooks/useSession'
import { companySchema } from '../schemas'
import type { CurrentUser } from '../types'
import { ProfileCard } from './ProfileCard'

const toValues = ({ company_name, rccm_number, tax_number }: Company) => ({
  company_name: company_name ?? '',
  rccm_number: rccm_number ?? '',
  tax_number: tax_number ?? '',
})

function Fields({ company }: { company: Company }) {
  const client = useQueryClient()
  const form = useForm({ resolver: zodResolver(companySchema), defaultValues: toValues(company) })
  const { errors, isSubmitting, isDirty } = form.formState
  const [saved, setSaved] = useState(false)

  const submit = form.handleSubmit(async (values) => {
    setSaved(false)
    try {
      const result = await updateCompany(values)
      client.setQueryData(['me', 'company'], result)
      client.setQueryData<CurrentUser | null>(sessionKey, (user) => user && { ...user, company_name: result.company_name })
      form.reset(toValues(result))
      setSaved(true)
    } catch (error) {
      applyApiError(form, error)
    }
  })

  return (
    <ProfileCard
      title="Mon entreprise"
      submitLabel="Enregistrer"
      onSubmit={submit}
      isSubmitting={isSubmitting}
      error={errors.root?.message}
      success={saved && !isDirty ? 'Entreprise enregistrée.' : undefined}
    >
      <div className="grid gap-gutter-md md:grid-cols-3">
        <TextField label="Nom de l’entreprise" autoComplete="organization" error={errors.company_name?.message} {...form.register('company_name')} />
        <TextField label="RCCM (facultatif)" error={errors.rccm_number?.message} {...form.register('rccm_number')} />
        <TextField label="Numéro impôt (facultatif)" error={errors.tax_number?.message} {...form.register('tax_number')} />
      </div>
    </ProfileCard>
  )
}

export function CompanyForm() {
  const { data, error, refetch } = useQuery({ queryKey: ['me', 'company'], queryFn: getCompany })

  if (error) return <LoadError error={error} onRetry={refetch} />
  return data ? <Fields company={data} /> : <p role="status">Chargement…</p>
}
