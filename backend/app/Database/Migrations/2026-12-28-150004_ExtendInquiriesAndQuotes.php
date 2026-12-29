<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M4 : demandes et devis. Ajouts uniquement. */
final class ExtendInquiriesAndQuotes extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE inquiries
              ADD COLUMN sourcing_assigned_to BIGINT UNSIGNED NULL,
              ADD CONSTRAINT fk_inquiries_sourcing FOREIGN KEY (sourcing_assigned_to) REFERENCES users(id)
            SQL);

        $this->db->query(<<<'SQL'
            ALTER TABLE customer_quotes
              ADD COLUMN payment_terms VARCHAR(500) NULL,
              ADD COLUMN estimated_delay_days SMALLINT UNSIGNED NULL
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE customer_quotes DROP COLUMN estimated_delay_days, DROP COLUMN payment_terms');
        $this->db->query('ALTER TABLE inquiries DROP FOREIGN KEY fk_inquiries_sourcing, DROP COLUMN sourcing_assigned_to');
    }
}
