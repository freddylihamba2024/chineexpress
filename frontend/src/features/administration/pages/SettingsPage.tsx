import { useQuery } from '@tanstack/react-query'
import { PageState } from '@/components/shared/PageState'
import { toRow } from '@/components/workspace/formBody'
import { PageHead, Panel } from '@/components/workspace/parts'
import { RecordForm } from '@/components/workspace/RecordForm'
import { labelOptions, transportModes, type Option } from '@/constants/statuses'
import { useCan } from '@/features/auth/hooks/useCan'
import { usePageMeta } from '@/hooks/usePageMeta'
import { getRates, getReference, listProvinces } from '@/services/reference'
import { get, post, put } from '@/services/request'
import type { Setting } from '../types'

const URL = '/admin/settings'
const { other: _other, ...modes } = transportModes
const methods: Option[] = [['MOBILE_MONEY', 'Mobile Money'], ['BANK_TRANSFER', 'Virement bancaire'], ['CASH', 'Espèces'], ['OTHER', 'Autre']]
const rateColumns = ['transport_mode', 'destination', 'goods_category', 'unit', 'unit_price', 'minimum_price', 'days_min', 'days_max']

function Places() {
  const { data: reference } = useQuery({ queryKey: ['reference'], queryFn: getReference })
  const { data: provinces } = useQuery({ queryKey: ['reference', 'provinces'], queryFn: listProvinces })
  const country = reference?.countries.find(({ iso2 }) => iso2 === 'CD')
  if (!country || !provinces) return <p role="status">Chargement…</p>

  return (
    <div className="flex flex-col gap-gutter-xl">
      <RecordForm
        key={`ville-${provinces.length}`}
        label="Ajouter la ville"
        fields={[{ name: 'name', label: 'Ville', required: true }, { name: 'province_id', label: 'Province', type: 'select', required: true, options: provinces.map(({ id, name }) => [String(id), name]) }]}
        submit={(body) => post('/admin/cities', { ...body, country_id: country.id })}
      />
      <RecordForm label="Ajouter la province" fields={[{ name: 'name', label: 'Province', required: true }]} submit={(body) => post('/admin/provinces', { ...body, country_id: country.id })} />
    </div>
  )
}

function FrancRate() {
  const { data: rates } = useQuery({ queryKey: ['reference', 'rates'], queryFn: getRates })
  if (!rates) return <p role="status">Chargement…</p>
  const current = rates.find(({ quote_currency }) => quote_currency === 'CDF')

  return (
    <RecordForm
      label="Enregistrer"
      fields={[{ name: 'rate', label: '1 USD = … francs congolais', type: 'amount', required: true }]}
      initial={{ rate: current ? String(Number(current.rate)) : '' }}
      submit={(body) => post('/admin/exchange-rates', { ...body, quote_currency: 'CDF' })}
    />
  )
}

export function SettingsPage() {
  usePageMeta({ title: 'Réglages', noindex: true })
  const can = useCan()
  const { data, error, refetch } = useQuery({ queryKey: [URL], queryFn: () => get<Setting[]>(URL) })

  if (!data) return <PageState error={error} onRetry={refetch} back={{ to: '/admin', label: 'Tableau de bord' }} />

  const value = <T,>(key: string) => data.find((setting) => setting.key === key)?.value as T
  const editable = can('settings.update')
  const deposit = value<{ enabled: boolean; percent: number; message: string | null }>('payments.deposit')

  return (
    <>
      <PageHead title="Réglages" meta={!editable && 'Lecture seule : seul un super administrateur peut les modifier.'} />
      <fieldset disabled={!editable} className="grid min-w-0 items-start gap-gutter-lg xl:grid-cols-2">
        <Panel title="Contact" help="Affiché aux visiteurs de la boutique.">
          <RecordForm
            label="Enregistrer"
            fields={[
              { name: 'phone', label: 'Téléphone', type: 'tel' },
              { name: 'whatsapp', label: 'WhatsApp', type: 'tel' },
              { name: 'email', label: 'E-mail', type: 'email' },
              { name: 'address', label: 'Adresse' },
            ]}
            initial={toRow(value<object>('company.contact'), ['phone', 'whatsapp', 'email', 'address'])}
            submit={(body) => put(`${URL}/contact`, body)}
          />
        </Panel>
        <Panel title="Mentions légales" help="Imprimées en bas des devis, factures et reçus. Un champ vide n’apparaît pas.">
          <RecordForm
            label="Enregistrer"
            fields={[
              { name: 'name', label: 'Nom officiel de l’entreprise' },
              { name: 'rccm', label: 'RCCM' },
              { name: 'national_id', label: 'Identification nationale' },
              { name: 'tax_number', label: 'Numéro impôt' },
            ]}
            initial={toRow(value<object>('company.legal'), ['name', 'rccm', 'national_id', 'tax_number'])}
            submit={(body) => put(`${URL}/legal`, body)}
          />
        </Panel>
        <Panel title="Taux du franc congolais" help="L’ancien taux reste dans l’historique. Un paiement garde le taux de son jour.">
          <FrancRate />
        </Panel>
        <Panel title="Acompte" help="Part de la marchandise et des frais qui lance l’achat en Chine. Le solde reste dû avant l’expédition ; le transport se paie à part." className="xl:col-span-2">
          <RecordForm
            label="Enregistrer"
            fields={[
              { name: 'percent', label: 'Acompte minimum sur la marchandise et les frais (%)', type: 'integer', required: true },
              { name: 'enabled', label: 'Paiement autorisé au client', type: 'select', required: true, options: [['1', 'Acompte minimum ou totalité'], ['0', 'Totalité uniquement']] },
              { name: 'message', label: 'Message affiché au client', type: 'textarea', wide: true },
            ]}
            initial={{ percent: String(deposit.percent), enabled: deposit.enabled ? '1' : '0', message: deposit.message ?? '' }}
            submit={(body) => put(`${URL}/deposit`, body)}
          />
        </Panel>
        <Panel title="Où les clients paient" help="Affiché au client au moment de payer." className="xl:col-span-2">
          <RecordForm
            label="Enregistrer"
            lists={[
              {
                name: 'instructions',
                title: 'Comptes et numéros',
                blank: { payment_method: '', label: '', details: '' },
                add: 'Ajouter un compte',
                fields: [
                  { name: 'payment_method', label: 'Moyen', type: 'select', required: true, options: methods },
                  { name: 'label', label: 'Nom affiché', required: true },
                  { name: 'details', label: 'Numéro ou compte, bénéficiaire', type: 'textarea', required: true },
                ],
              },
            ]}
            rows={{ instructions: value<object[]>('payments.instructions').map((row) => toRow(row, ['payment_method', 'label', 'details'])) }}
            submit={(body) => put(`${URL}/payment-instructions`, body)}
          />
        </Panel>
        <Panel title="Frais de service" help="Calculés dans chaque devis. En dessous, un motif est demandé et seul un super administrateur peut envoyer le devis. À zéro : aucune règle." className="xl:col-span-2">
          <RecordForm
            label="Enregistrer"
            fields={[
              { name: 'percent', label: 'Pourcentage de la marchandise (%)', type: 'amount', required: true },
              { name: 'minimum', label: 'Minimum par devis (USD)', type: 'amount', required: true },
            ]}
            initial={toRow(value<object>('quotes.service_fee'), ['percent', 'minimum'])}
            submit={(body) => put(`${URL}/service-fee`, body)}
          />
        </Panel>
        <Panel title="Minimum par commande" help="Marchandise seule, sans les frais ni le transport. En dessous, le client ne peut pas envoyer son panier, et un devis demande un motif et l’envoi par un super administrateur. À zéro : aucune règle." className="xl:col-span-2">
          <RecordForm
            label="Enregistrer"
            fields={[{ name: 'amount', label: 'Minimum de marchandise (USD)', type: 'amount', required: true }]}
            initial={{ amount: String(value('orders.minimum')) }}
            submit={(body) => put(`${URL}/order-minimum`, body)}
          />
        </Panel>
        <Panel title="Durée des devis" help="Proposée quand un devis n’a pas de date de fin.">
          <RecordForm label="Enregistrer" fields={[{ name: 'days', label: 'Jours', type: 'integer', required: true }]} initial={{ days: String(value('quotes.validity_days')) }} submit={(body) => put(`${URL}/quote-validity`, body)} />
        </Panel>
        <Panel title="Remise de la marchandise">
          <RecordForm
            label="Enregistrer"
            fields={[{ name: 'required', label: 'Exiger le paiement du transport avant de remettre la marchandise', type: 'checkbox', wide: true }]}
            initial={{ required: value('logistics.transport_paid_before_handover') ? '1' : '0' }}
            submit={(body) => put(`${URL}/transport-payment`, body)}
          />
        </Panel>
        <Panel title="Tarifs de fret" help="Utilisés par le calculateur de la boutique, en USD." className="xl:col-span-2">
          <RecordForm
            label="Enregistrer les tarifs"
            lists={[
              {
                name: 'rates',
                title: 'Tarifs',
                blank: { transport_mode: 'air', destination: '', goods_category: '', unit: 'kg', unit_price: '', minimum_price: '', days_min: '', days_max: '' },
                add: 'Ajouter un tarif',
                fields: [
                  { name: 'transport_mode', label: 'Transport', type: 'select', required: true, options: labelOptions(modes) },
                  { name: 'destination', label: 'Destination', required: true },
                  { name: 'goods_category', label: 'Marchandise', required: true },
                  { name: 'unit', label: 'Unité', type: 'select', required: true, options: [['kg', 'Kilogramme'], ['m3', 'Mètre cube']] },
                  { name: 'unit_price', label: 'Prix par unité', type: 'amount', required: true },
                  { name: 'minimum_price', label: 'Prix minimum', type: 'amount' },
                  { name: 'days_min', label: 'Jours, au moins', type: 'integer', required: true },
                  { name: 'days_max', label: 'Jours, au plus', type: 'integer', required: true },
                ],
              },
            ]}
            rows={{ rates: value<object[]>('freight.rates').map((row) => toRow(row, rateColumns)) }}
            submit={(body) => put(`${URL}/freight-rates`, body)}
          />
        </Panel>
        <Panel title="Villes livrées" help="Proposées dans les adresses des clients.">
          <Places />
        </Panel>
      </fieldset>
    </>
  )
}
