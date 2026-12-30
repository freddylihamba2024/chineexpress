import { LogOut } from 'lucide-react'
import { FormAlert } from '@/components/forms/FormAlert'
import { Button } from '@/components/ui/Button'
import { Columns, PageHead, Panel } from '@/components/workspace/parts'
import { usePageMeta } from '@/hooks/usePageMeta'
import { toApiError } from '@/services/apiError'
import { AddressBook } from '../components/AddressBook'
import { CompanyForm } from '../components/CompanyForm'
import { EmailCard } from '../components/EmailCard'
import { IdentityForm } from '../components/IdentityForm'
import { PasswordForm } from '../components/PasswordForm'
import { PhoneCard } from '../components/PhoneCard'
import { useLogout, useSession } from '../hooks/useSession'

/** Commune aux clients et à l'équipe ; adresses et entreprise ne concernent que les clients. */
export function AccountPage() {
  usePageMeta({ title: 'Mon profil', noindex: true })
  const { data: user } = useSession()
  const logout = useLogout()

  if (!user) return null

  const isCustomer = user.roles.includes('CUSTOMER')

  const logoutButton = (
    <>
      {logout.error && <FormAlert>{toApiError(logout.error).message}</FormAlert>}
      <Button variant="danger" className="min-h-11 sm:self-start" disabled={logout.isPending} onClick={() => logout.mutate()}>
        <LogOut className="size-4" aria-hidden="true" />
        Se déconnecter
      </Button>
    </>
  )

  if (!isCustomer) {
    return (
      <>
        <PageHead title="Mon profil" meta={`${user.first_name} ${user.last_name}`} />
        <Columns
          aside={
            <>
              <PhoneCard user={user} help="Ce numéro sert à vous connecter. Il ne se modifie pas ici." narrow />
              <Panel title="Session" help="Déconnectez-vous si vous partagez cet appareil.">
                <div className="flex flex-col gap-gutter-md">{logoutButton}</div>
              </Panel>
            </>
          }
        >
          <IdentityForm user={user} />
          <PasswordForm />
        </Columns>
      </>
    )
  }

  return (
    <div className="flex flex-col gap-gutter-lg">
      <h1 className="font-headline text-headline-md text-primary-navy">Mon profil</h1>
      <IdentityForm user={user} />
      <EmailCard user={user} />
      <PhoneCard user={user} />
      <CompanyForm />
      <AddressBook />
      <PasswordForm />
      {logoutButton}
    </div>
  )
}
