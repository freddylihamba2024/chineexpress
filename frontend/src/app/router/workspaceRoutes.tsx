import type { RouteObject } from 'react-router'
import { RequireAuth } from '@/features/auth/components/guards'

type Page = keyof typeof import('./workspacePages')

const lazy = (name: Page) => async () => ({ Component: (await import('./workspacePages'))[name] })
const page = (path: string, name: Page): RouteObject => ({ path, lazy: lazy(name) })
const gate = (permission: string, ...children: RouteObject[]): RouteObject => ({ element: <RequireAuth permission={permission} />, children })

const shared = [page('notifications', 'NotificationsPage'), page('profil', 'AccountPage')]

export const workspaceRoutes: RouteObject[] = [
  {
    element: <RequireAuth space="/admin" />,
    children: [
      {
        path: 'admin',
        lazy: lazy('WorkspaceLayout'),
        children: [
          { index: true, lazy: lazy('DashboardPage') },
          ...shared,
          gate('inquiries.view', page('demandes', 'InquiriesPage'), page('demandes/:id', 'InquiryPage')),
          gate('quotes.create', page('devis/nouveau', 'NewQuotePage')),
          gate('quotes.view', page('devis', 'QuotesPage'), page('devis/:id', 'QuotePage')),
          gate('orders.view', page('commandes', 'OrdersPage'), page('commandes/:id', 'OrderPage')),
          gate('payments.create', page('paiements/nouveau', 'RecordPaymentPage')),
          gate('payments.view', page('paiements', 'PaymentsPage'), page('paiements/:id', 'PaymentPage'), page('remboursements', 'RefundsPage'), page('rapport', 'SalesReportPage')),
          gate('support.view', page('messages', 'ConversationsPage'), page('messages/:id', 'ConversationPage')),
          gate('customers.view', page('clients', 'CustomersPage'), page('clients/:id', 'CustomerPage')),
          gate('products.create', page('trouver', 'FindProductsPage'), page('imports', 'ImportsPage'), page('imports/csv', 'CsvImportPage'), page('imports/publier', 'PublishImportsPage'), page('imports/:id', 'ImportPage'), page('produits/nouveau', 'NewProductPage')),
          gate('products.view', page('produits', 'ProductsPage'), page('produits/:id', 'ProductEditPage'), page('categories', 'CategoriesPage')),
          gate('purchases.create', page('achats/nouveau', 'NewPurchasePage')),
          gate('purchases.view', page('achats', 'PurchasesPage'), page('achats/:id', 'PurchasePage')),
          gate('suppliers.view', page('fournisseurs', 'SuppliersPage'), page('fournisseurs/:id', 'SupplierPage')),
          gate('shipments.create', page('expeditions/nouveau', 'NewShipmentPage')),
          gate(
            'shipments.view',
            page('expeditions', 'ShipmentsPage'),
            page('expeditions/:id', 'ShipmentPage'),
            page('groupages', 'GroupsPage'),
            page('groupages/:id', 'GroupPage'),
            page('transporteurs', 'CarriersPage'),
          ),
          gate('users.view', page('equipe', 'TeamPage')),
          gate('roles.view', page('roles', 'RolesPage')),
          gate('audit.view', page('journal', 'JournalPage')),
          gate('settings.view', page('reglages', 'SettingsPage')),
          gate('settings.update', page('prix', 'PricingPage')),
        ],
      },
    ],
  },
  {
    element: <RequireAuth space="/partenaire" />,
    children: [
      {
        path: 'partenaire',
        lazy: lazy('WorkspaceLayout'),
        children: [
          { index: true, lazy: lazy('PartnerDashboardPage') },
          ...shared,
          page('demandes', 'PartnerInquiriesPage'),
          page('demandes/:id', 'PartnerInquiryPage'),
          page('achats', 'PartnerPurchasesPage'),
          page('achats/:id', 'PartnerPurchasePage'),
        ],
      },
    ],
  },
]
