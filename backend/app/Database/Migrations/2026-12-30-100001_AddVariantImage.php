<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** M16 : photo montrée quand le client choisit une variante. Ajout uniquement. */
final class AddVariantImage extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
            ALTER TABLE product_variants
              ADD COLUMN image_id BIGINT UNSIGNED NULL AFTER variant_name,
              ADD CONSTRAINT fk_variants_image FOREIGN KEY (image_id) REFERENCES product_images(id) ON DELETE SET NULL
            SQL);
    }

    /** Supprime uniquement ce que cette migration a ajouté, avec les données qui s'y trouvent. */
    public function down(): void
    {
        $this->db->query('ALTER TABLE product_variants DROP FOREIGN KEY fk_variants_image');
        $this->db->query('ALTER TABLE product_variants DROP COLUMN image_id');
    }
}
