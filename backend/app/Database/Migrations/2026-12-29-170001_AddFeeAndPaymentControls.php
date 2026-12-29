<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M14 : auteur d'un paiement saisi par l'équipe, motif des frais réduits et droit de les accorder. Ajouts uniquement. */
final class AddFeeAndPaymentControls extends Migration
{
    private const PERMISSION = 'quotes.discount';

    public function up(): void
    {
        $this->db->query('ALTER TABLE payments ADD COLUMN recorded_by BIGINT UNSIGNED NULL, ADD CONSTRAINT fk_payments_recorder FOREIGN KEY (recorded_by) REFERENCES users(id)');
        // Paiements déjà saisis par l'équipe : leur auteur est au journal.
        $this->db->query(
            "UPDATE payments p JOIN activity_logs a ON a.entity_type = 'payment' AND a.entity_id = p.id AND a.action = 'payment.declared'
                SET p.recorded_by = a.user_id, p.updated_at = p.updated_at
              WHERE a.user_id <> p.customer_id",
        );
        $this->db->query('ALTER TABLE customer_quotes ADD COLUMN fee_reason VARCHAR(500) NULL');
        $this->db->query('INSERT IGNORE INTO permissions (code, name, module) VALUES (?, ?, ?)', [self::PERMISSION, 'Envoyer un devis avec une réduction', 'quotes']);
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
        $this->db->query('ALTER TABLE customer_quotes DROP COLUMN fee_reason');
        $this->db->query('ALTER TABLE payments DROP FOREIGN KEY fk_payments_recorder, DROP COLUMN recorded_by');
    }
}
