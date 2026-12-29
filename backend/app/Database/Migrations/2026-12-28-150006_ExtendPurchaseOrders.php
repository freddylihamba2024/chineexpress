<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M6 : approvisionnement. Ajouts uniquement. */
final class ExtendPurchaseOrders extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE purchase_orders
              ADD COLUMN assigned_to BIGINT UNSIGNED NULL,
              ADD COLUMN procurement_status ENUM('pending','supplier_payment','supplier_confirmed','in_preparation','goods_ready','awaiting_shipment','shipped','issue') NOT NULL DEFAULT 'pending',
              ADD CONSTRAINT fk_po_assignee FOREIGN KEY (assigned_to) REFERENCES users(id)
            SQL);

        $this->db->query(<<<'SQL'
            CREATE TABLE purchase_order_status_history (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              purchase_order_id BIGINT UNSIGNED NOT NULL,
              old_status VARCHAR(40) NULL,
              new_status VARCHAR(40) NOT NULL,
              note VARCHAR(1000) NULL,
              changed_by BIGINT UNSIGNED NULL,
              changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_po_history_date (purchase_order_id, changed_at),
              CONSTRAINT fk_po_history_po FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id),
              CONSTRAINT fk_po_history_user FOREIGN KEY (changed_by) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE purchase_order_status_history');
        $this->db->query('ALTER TABLE purchase_orders DROP FOREIGN KEY fk_po_assignee, DROP COLUMN procurement_status, DROP COLUMN assigned_to');
    }
}
