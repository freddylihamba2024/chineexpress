<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M7 : rôle « Partenaire Chine », permissions et droits par défaut. Aucune structure modifiée. */
final class SeedAccessControl extends Migration
{
    /** Permissions par module : code => libellé. */
    private const PERMISSIONS = [
        'products' => [
            'products.view'     => 'Voir les produits',
            'products.create'   => 'Créer des produits',
            'products.update'   => 'Modifier les produits',
            'products.validate' => 'Publier les produits',
        ],
        'suppliers' => [
            'suppliers.view'     => 'Voir les fournisseurs',
            'suppliers.create'   => 'Créer des fournisseurs',
            'suppliers.update'   => 'Modifier les fournisseurs',
            'suppliers.validate' => 'Vérifier les fournisseurs',
        ],
        'inquiries' => [
            'inquiries.view'          => 'Voir toutes les demandes',
            'inquiries.view_assigned' => 'Voir les demandes assignées, sans identité du client',
            'inquiries.update'        => 'Traiter et assigner les demandes',
        ],
        'supplier_quotes' => [
            'supplier_quotes.view'     => 'Voir les propositions fournisseurs',
            'supplier_quotes.create'   => 'Envoyer une proposition fournisseur',
            'supplier_quotes.validate' => 'Retenir ou rejeter une proposition',
        ],
        'quotes' => [
            'quotes.view'     => 'Voir les devis',
            'quotes.create'   => 'Créer des devis',
            'quotes.update'   => 'Modifier les devis',
            'quotes.validate' => 'Valider et envoyer les devis',
        ],
        'orders' => [
            'orders.view'     => 'Voir les commandes',
            'orders.update'   => 'Modifier les commandes',
            'orders.validate' => 'Confirmer ou annuler les commandes',
        ],
        'payments' => [
            'payments.view'     => 'Voir les paiements',
            'payments.create'   => 'Enregistrer un paiement',
            'payments.validate' => 'Valider ou rejeter un paiement',
        ],
        'purchases' => [
            'purchases.view'            => 'Voir tous les achats',
            'purchases.view_assigned'   => 'Voir les achats assignés, sans identité du client',
            'purchases.create'          => 'Créer des achats',
            'purchases.update'          => 'Modifier les achats',
            'purchases.update_assigned' => 'Mettre à jour les achats assignés',
            'purchases.validate'        => 'Approuver les achats et décaissements',
        ],
        'shipments' => [
            'shipments.view'     => 'Voir les expéditions',
            'shipments.create'   => 'Créer des expéditions',
            'shipments.update'   => 'Mettre à jour les expéditions',
            'shipments.validate' => 'Clôturer les expéditions',
        ],
        'customers' => [
            'customers.view'   => 'Voir les clients',
            'customers.update' => 'Modifier ou suspendre les clients',
        ],
        'support' => [
            'support.view'  => 'Voir les conversations',
            'support.reply' => 'Répondre aux clients',
        ],
        'users' => [
            'users.view'   => 'Voir les utilisateurs internes',
            'users.create' => 'Inviter un utilisateur interne',
            'users.update' => 'Modifier les utilisateurs internes',
        ],
        'roles' => [
            'roles.view'   => 'Voir les rôles et permissions',
            'roles.update' => 'Modifier les permissions des rôles',
        ],
        'audit'    => ['audit.view' => "Voir le journal d'activité"],
        'settings' => [
            'settings.view'   => 'Voir les paramètres',
            'settings.update' => 'Modifier les paramètres',
        ],
    ];

    /** Droits de départ, modifiables ensuite dans l'administration. */
    private const GRANTS = [
        'SALES_AGENT' => [
            'products.view', 'inquiries.view', 'inquiries.update', 'supplier_quotes.view', 'quotes.view', 'quotes.create',
            'quotes.update', 'orders.view', 'orders.update', 'payments.view', 'customers.view', 'customers.update',
            'support.view', 'support.reply',
        ],
        'PROCUREMENT_AGENT' => [
            'products.view', 'products.create', 'products.update', 'suppliers.view', 'suppliers.create', 'suppliers.update',
            'inquiries.view', 'supplier_quotes.view', 'supplier_quotes.create', 'supplier_quotes.validate', 'orders.view',
            'purchases.view', 'purchases.create', 'purchases.update',
        ],
        'LOGISTICS_AGENT' => ['orders.view', 'purchases.view', 'shipments.view', 'shipments.create', 'shipments.update'],
        'CHINA_PARTNER'   => ['inquiries.view_assigned', 'supplier_quotes.create', 'purchases.view_assigned', 'purchases.update_assigned'],
    ];

    /** Réservées au super administrateur. */
    private const SUPER_ADMIN_ONLY = ['roles.update', 'settings.update'];

    public function up(): void
    {
        $this->db->query(
            'INSERT IGNORE INTO roles (code, name, description, is_system) VALUES (?, ?, ?, 1)',
            ['CHINA_PARTNER', 'Partenaire Chine', 'Propositions fournisseurs et achats assignés, sans accès aux données clients'],
        );

        $codes = [];

        foreach (self::PERMISSIONS as $module => $permissions) {
            foreach ($permissions as $code => $name) {
                $this->db->query('INSERT IGNORE INTO permissions (code, name, module) VALUES (?, ?, ?)', [$code, $name, $module]);
                $codes[] = $code;
            }
        }

        $grants = self::GRANTS + [
            'SUPER_ADMIN' => $codes,
            'ADMIN'       => array_values(array_diff($codes, self::SUPER_ADMIN_ONLY)),
        ];

        foreach ($grants as $role => $granted) {
            $this->db->query(
                'INSERT IGNORE INTO role_permissions (role_id, permission_id)
                 SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code IN ? WHERE r.code = ?',
                [$granted, $role],
            );
        }
    }

    public function down(): void
    {
        $this->db->query('DELETE FROM role_permissions');
        $this->db->query('DELETE FROM permissions');
        // Échoue volontairement si le rôle est encore attribué à un utilisateur.
        $this->db->query("DELETE FROM roles WHERE code = 'CHINA_PARTNER'");
    }
}
