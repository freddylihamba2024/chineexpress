<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M5 : paiements. Ajouts uniquement. */
final class ExtendPayments extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE payments
              ADD COLUMN purpose ENUM('merchandise','shipping') NOT NULL DEFAULT 'merchandise',
              ADD COLUMN exchange_rate_snapshot DECIMAL(20,8) NULL,
              ADD COLUMN order_currency_amount DECIMAL(18,2) NULL,
              ADD COLUMN verified_by BIGINT UNSIGNED NULL,
              ADD COLUMN verified_at DATETIME NULL,
              ADD COLUMN rejection_reason VARCHAR(500) NULL,
              ADD KEY idx_payments_reference (transaction_reference),
              ADD CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by) REFERENCES users(id)
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE payments DROP FOREIGN KEY fk_payments_verifier, DROP KEY idx_payments_reference, DROP COLUMN rejection_reason, DROP COLUMN verified_at, DROP COLUMN verified_by, DROP COLUMN order_currency_amount, DROP COLUMN exchange_rate_snapshot, DROP COLUMN purpose');
    }
}
