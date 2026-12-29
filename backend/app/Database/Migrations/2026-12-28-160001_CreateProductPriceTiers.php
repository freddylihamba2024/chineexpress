<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M8 : prix dégressifs par quantité. Ajout uniquement. */
final class CreateProductPriceTiers extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            CREATE TABLE product_price_tiers (
              variant_id BIGINT UNSIGNED NOT NULL,
              min_quantity INT UNSIGNED NOT NULL,
              unit_price DECIMAL(18,2) NOT NULL,
              PRIMARY KEY (variant_id, min_quantity),
              CONSTRAINT fk_price_tiers_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('DROP TABLE product_price_tiers');
    }
}
