<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M2 : profils clients. Ajouts uniquement. */
final class CreateCustomerProfiles extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE customer_profiles (
              user_id BIGINT UNSIGNED PRIMARY KEY,
              company_name VARCHAR(200) NULL,
              rccm_number VARCHAR(80) NULL,
              tax_number VARCHAR(80) NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              CONSTRAINT fk_customer_profiles_user FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE customer_profiles');
    }
}
