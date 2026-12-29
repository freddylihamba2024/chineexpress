<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M3 : pièces jointes. Ajouts uniquement. */
final class CreateAttachments extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE attachments (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              entity_type VARCHAR(60) NOT NULL,
              entity_id BIGINT UNSIGNED NOT NULL,
              original_name VARCHAR(255) NOT NULL,
              storage_path VARCHAR(500) NOT NULL,
              mime_type VARCHAR(100) NOT NULL,
              size_bytes BIGINT UNSIGNED NOT NULL,
              visibility ENUM('customer','partner','internal') NOT NULL DEFAULT 'internal',
              uploaded_by BIGINT UNSIGNED NOT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_attachments_entity (entity_type, entity_id),
              CONSTRAINT fk_attachments_user FOREIGN KEY (uploaded_by) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE attachments');
    }
}
