<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M13 : prix affiché au client au moment de sa demande, en USD. Ajout uniquement. */
final class AddInquiryItemPrice extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE inquiry_items ADD COLUMN unit_price_snapshot DECIMAL(18,2) NULL');
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE inquiry_items DROP COLUMN unit_price_snapshot');
    }
}
