<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M11 : poids d'une pièce, utile pour estimer le fret. Ajout uniquement. */
final class AddVariantWeight extends Migration
{
    public function up(): void
    {
        $this->db->query('ALTER TABLE product_variants ADD COLUMN weight_kg DECIMAL(10,3) NULL AFTER minimum_order_quantity');
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE product_variants DROP COLUMN weight_kg');
    }
}
