import { createBrowserRouter } from 'react-router'
import { AccountLayout } from '@/app/layouts/AccountLayout'
import { RootLayout } from '@/app/layouts/RootLayout'
import { AuthLayout } from '@/features/auth/components/AuthLayout'
import { GuestOnly, RequireAuth } from '@/features/auth/components/guards'
import { AccountPage } from '@/features/auth/pages/AccountPage'
import { ForgotPasswordPage } from '@/features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '@/features/auth/pages/LoginPage'
import { RegisterPage } from '@/features/auth/pages/RegisterPage'
import { VerifyEmailPage } from '@/features/auth/pages/VerifyEmailPage'
import { CustomerDashboardPage } from '@/features/dashboard/pages/CustomerDashboardPage'
import { NotificationsPage } from '@/features/notifications/pages/NotificationsPage'
import { MyOrderPage } from '@/features/orders/pages/MyOrderPage'
import { MyOrdersPage } from '@/features/orders/pages/MyOrdersPage'
import { MyPaymentPage } from '@/features/payments/pages/MyPaymentPage'
import { MyPaymentsPage } from '@/features/payments/pages/MyPaymentsPage'
import { NewPaymentPage } from '@/features/payments/pages/NewPaymentPage'
import { MyInquiriesPage } from '@/features/quotations/pages/MyInquiriesPage'
import { MyInquiryPage } from '@/features/quotations/pages/MyInquiryPage'
import { MyQuotePage } from '@/features/quotations/pages/MyQuotePage'
import { MyQuotesPage } from '@/features/quotations/pages/MyQuotesPage'
import { StorefrontLayout } from '@/features/storefront/components/StorefrontLayout'
import { CartPage } from '@/features/storefront/pages/CartPage'
import { CataloguePage } from '@/features/storefront/pages/CataloguePage'
import { FreightPage } from '@/features/storefront/pages/FreightPage'
import { HelpPage } from '@/features/storefront/pages/HelpPage'
import { HomePage } from '@/features/storefront/pages/HomePage'
import { PrivacyPage } from '@/features/storefront/pages/PrivacyPage'
import { ProductPage } from '@/features/storefront/pages/ProductPage'
import { SendInquiryPage } from '@/features/storefront/pages/SendInquiryPage'
import { TermsPage } from '@/features/storefront/pages/TermsPage'
import { WholesalePage } from '@/features/storefront/pages/WholesalePage'
import { MyConversationPage } from '@/features/support/pages/MyConversationPage'
import { MyConversationsPage } from '@/features/support/pages/MyConversationsPage'
import { NewConversationPage } from '@/features/support/pages/NewConversationPage'
import { ErrorPage } from '@/features/system/pages/ErrorPage'
import { NotFoundPage } from '@/features/system/pages/NotFoundPage'
import { StatusPage } from '@/features/system/pages/StatusPage'
import { workspaceRoutes } from './workspaceRoutes'

export const router = createBrowserRouter([
  {
    element: <RootLayout />,
    errorElement: <ErrorPage />,
    // Pendant le chargement du code de l'administration.
    hydrateFallbackElement: <p role="status" className="p-page-margin-mobile">Chargement…</p>,
    children: [
      {
        element: <StorefrontLayout />,
        children: [
          { index: true, element: <HomePage /> },
          { path: 'catalogue', element: <CataloguePage /> },
          { path: 'produits/:slug', element: <ProductPage /> },
          { path: 'panier', element: <CartPage /> },
          // La demande est liée à un compte ; après connexion, le client revient ici.
          { element: <RequireAuth />, children: [{ path: 'panier/envoyer', element: <SendInquiryPage /> }] },
          {
            element: <RequireAuth />,
            children: [
              {
                path: 'compte',
                element: <AccountLayout />,
                children: [
                  { path: 'profil', element: <AccountPage /> },
                  { path: 'notifications', element: <NotificationsPage /> },
                  {
                    element: <RequireAuth role="CUSTOMER" />,
                    children: [
                      { index: true, element: <CustomerDashboardPage /> },
                      { path: 'demandes', element: <MyInquiriesPage /> },
                      { path: 'demandes/:id', element: <MyInquiryPage /> },
                      { path: 'devis', element: <MyQuotesPage /> },
                      { path: 'devis/:id', element: <MyQuotePage /> },
                      { path: 'commandes', element: <MyOrdersPage /> },
                      { path: 'commandes/:id', element: <MyOrderPage /> },
                      { path: 'paiements', element: <MyPaymentsPage /> },
                      { path: 'paiements/nouveau', element: <NewPaymentPage /> },
                      { path: 'paiements/:id', element: <MyPaymentPage /> },
                      { path: 'messages', element: <MyConversationsPage /> },
                      { path: 'messages/nouveau', element: <NewConversationPage /> },
                      { path: 'messages/:id', element: <MyConversationPage /> },
                    ],
                  },
                ],
              },
            ],
          },
          { path: 'grossistes', element: <WholesalePage /> },
          { path: 'calculateur-fret', element: <FreightPage /> },
          { path: 'aide', element: <HelpPage /> },
          { path: 'conditions', element: <TermsPage /> },
          { path: 'confidentialite', element: <PrivacyPage /> },
        ],
      },
      ...workspaceRoutes,
      { path: 'etat', element: <StatusPage /> },
      {
        element: <GuestOnly />,
        children: [
          {
            element: <AuthLayout />,
            children: [
              { path: 'connexion', element: <LoginPage /> },
              { path: 'inscription', element: <RegisterPage /> },
              { path: 'mot-de-passe-oublie', element: <ForgotPasswordPage /> },
            ],
          },
        ],
      },
      {
        element: <RequireAuth />,
        children: [{ element: <AuthLayout />, children: [{ path: 'verification', element: <VerifyEmailPage /> }] }],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])
