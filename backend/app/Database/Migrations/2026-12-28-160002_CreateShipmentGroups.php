<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M9 : groupage de plusieurs expéditions. Ajouts uniquement. */
final class CreateShipmentGroups extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE shipment_groups (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              group_number VARCHAR(40) NOT NULL UNIQUE,
              shipping_partner_id BIGINT UNSIGNED NULL,
              transport_mode ENUM('air','sea','road','multimodal','other') NOT NULL,
              status ENUM('open','closed','departed','arrived','cancelled') NOT NULL DEFAULT 'open',
              total_cost DECIMAL(18,2) NULL,
              currency_code CHAR(3) NOT NULL DEFAULT 'USD',
              closes_at DATETIME NULL,
              departed_at DATETIME NULL,
              arrived_at DATETIME NULL,
              notes TEXT NULL,
              created_by BIGINT UNSIGNED NOT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              CONSTRAINT fk_shipment_groups_partner FOREIGN KEY (shipping_partner_id) REFERENCES shipping_partners(id),
              CONSTRAINT fk_shipment_groups_currency FOREIGN KEY (currency_code) REFERENCES currencies(code),
              CONSTRAINT fk_shipment_groups_author FOREIGN KEY (created_by) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
        $this->db->query(<<<'SQL'
            CREATE TABLE shipment_group_items (
              shipment_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
              group_id BIGINT UNSIGNED NOT NULL,
              cost_share DECIMAL(18,2) NULL,
              CONSTRAINT fk_group_items_shipment FOREIGN KEY (shipment_id) REFERENCES shipments(id),
              CONSTRAINT fk_group_items_group FOREIGN KEY (group_id) REFERENCES shipment_groups(id)
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE shipment_group_items');
        $this->db->query('DROP TABLE shipment_groups');
    }
}
