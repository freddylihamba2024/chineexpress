<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M1 : authentification. Ajouts uniquement. */
final class CreateAuthenticationTables extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE refresh_tokens (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              user_id BIGINT UNSIGNED NOT NULL,
              token_hash CHAR(64) NOT NULL UNIQUE,
              family_id CHAR(36) NOT NULL,
              expires_at DATETIME NOT NULL,
              revoked_at DATETIME NULL,
              ip_address VARCHAR(45) NULL,
              user_agent VARCHAR(500) NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_refresh_family (family_id),
              CONSTRAINT fk_refresh_user FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);

        $this->db->query(<<<'SQL'
            CREATE TABLE verification_codes (
              id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              user_id BIGINT UNSIGNED NOT NULL,
              purpose ENUM('phone_verification','email_verification','password_reset') NOT NULL,
              code_hash VARCHAR(255) NOT NULL,
              attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
              expires_at DATETIME NOT NULL,
              consumed_at DATETIME NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              KEY idx_codes_user_purpose (user_id, purpose, created_at),
              CONSTRAINT fk_codes_user FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE verification_codes');
        $this->db->query('DROP TABLE refresh_tokens');
    }
}
