import {
  BarChart3, Boxes, ClipboardList, Container, CreditCard, FileText, FolderTree, History, Import, KeyRound, LayoutDashboard, MessageSquare, Package, Percent, Plane, Search, Settings, ShoppingCart, Store, Truck, Undo2, UserCog, Users, type LucideIcon,
} from 'lucide-react'

interface WorkspaceLink {
  to: string
  label: string
  icon: LucideIcon
  permission?: string
}

export interface LinkGroup {
  title?: string
  links: WorkspaceLink[]
}

export const adminLinks: LinkGroup[] = [
  { links: [{ to: '/admin', label: 'Tableau de bord', icon: LayoutDashboard }] },
  {
    title: 'Ventes',
    links: [
      { to: '/admin/demandes', label: 'Demandes', icon: ClipboardList, permission: 'inquiries.view' },
      { to: '/admin/devis', label: 'Devis', icon: FileText, permission: 'quotes.view' },
      { to: '/admin/commandes', label: 'Commandes', icon: Package, permission: 'orders.view' },
      { to: '/admin/paiements', label: 'Paiements', icon: CreditCard, permission: 'payments.view' },
      { to: '/admin/remboursements', label: 'Remboursements', icon: Undo2, permission: 'payments.view' },
      { to: '/admin/messages', label: 'Messages', icon: MessageSquare, permission: 'support.view' },
      { to: '/admin/clients', label: 'Clients', icon: Users, permission: 'customers.view' },
    ],
  },
  {
    title: 'Chine et transport',
    links: [
      { to: '/admin/achats', label: 'Achats', icon: ShoppingCart, permission: 'purchases.view' },
      { to: '/admin/fournisseurs', label: 'Fournisseurs', icon: Store, permission: 'suppliers.view' },
      { to: '/admin/expeditions', label: 'Expéditions', icon: Plane, permission: 'shipments.view' },
      { to: '/admin/groupages', label: 'Groupages', icon: Container, permission: 'shipments.view' },
      { to: '/admin/transporteurs', label: 'Transporteurs', icon: Truck, permission: 'shipments.view' },
    ],
  },
  {
    title: 'Catalogue',
    links: [
      { to: '/admin/trouver', label: 'Trouver des produits', icon: Search, permission: 'products.create' },
      { to: '/admin/imports', label: 'Imports', icon: Import, permission: 'products.create' },
      { to: '/admin/produits', label: 'Produits', icon: Boxes, permission: 'products.view' },
      { to: '/admin/categories', label: 'Catégories', icon: FolderTree, permission: 'products.view' },
      { to: '/admin/prix', label: 'Marge et taux', icon: Percent, permission: 'settings.update' },
    ],
  },
  {
    title: 'Gestion',
    links: [
      { to: '/admin/rapport', label: 'Rapport des ventes', icon: BarChart3, permission: 'payments.view' },
      { to: '/admin/equipe', label: 'Équipe', icon: UserCog, permission: 'users.view' },
      { to: '/admin/roles', label: 'Rôles', icon: KeyRound, permission: 'roles.view' },
      { to: '/admin/journal', label: 'Journal', icon: History, permission: 'audit.view' },
      { to: '/admin/reglages', label: 'Réglages', icon: Settings, permission: 'settings.view' },
    ],
  },
]

export const partnerLinks: LinkGroup[] = [
  {
    links: [
      { to: '/partenaire', label: 'Tableau de bord', icon: LayoutDashboard },
      { to: '/partenaire/demandes', label: 'Demandes', icon: ClipboardList },
      { to: '/partenaire/achats', label: 'Achats', icon: ShoppingCart },
    ],
  },
]
