<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M12 : rappel avant l'expiration d'un devis et nouvel essai des messages en échec. Ajouts uniquement. */
final class AddQuoteReminderAndRetries extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE customer_quotes ADD COLUMN reminded_at DATETIME NULL');
        $this->db->query('ALTER TABLE notifications ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN next_attempt_at DATETIME NULL');
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE notifications DROP COLUMN next_attempt_at, DROP COLUMN attempts');
        $this->db->query('ALTER TABLE customer_quotes DROP COLUMN reminded_at');
    }
}
