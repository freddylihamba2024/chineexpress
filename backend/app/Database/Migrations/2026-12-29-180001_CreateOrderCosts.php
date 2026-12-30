<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M15 : autres coûts d'une commande et droit de voir son gain, réservé au super administrateur. Ajouts uniquement. */
final class CreateOrderCosts extends Migration
{
    private const PERMISSION = 'profits.view';

    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE order_costs (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              order_id BIGINT UNSIGNED NOT NULL,
              category ENUM('payment_fee','partner_commission','local_delivery','transport','customs','loss','other') NOT NULL,
              amount DECIMAL(18,2) NOT NULL,
              note VARCHAR(255) NULL,
              created_by BIGINT UNSIGNED NOT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              CONSTRAINT fk_order_costs_order FOREIGN KEY (order_id) REFERENCES orders(id),
              CONSTRAINT fk_order_costs_author FOREIGN KEY (created_by) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
        $this->db->query('INSERT IGNORE INTO permissions (code, name, module) VALUES (?, ?, ?)', [self::PERMISSION, 'Voir le gain des commandes et saisir leurs coûts', 'profits']);
        $this->db->query(
            "INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p ON p.code = ? WHERE r.code = 'SUPER_ADMIN'",
            [self::PERMISSION],
        );
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DELETE rp FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE p.code = ?', [self::PERMISSION]);
        $this->db->query('DELETE FROM permissions WHERE code = ?', [self::PERMISSION]);
        $this->db->query('DROP TABLE order_costs');
    }
}
