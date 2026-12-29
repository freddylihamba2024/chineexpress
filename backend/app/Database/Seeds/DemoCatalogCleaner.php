<?php

namespace App\Database\Seeds;

use App\Libraries\FileStore;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Database\Seeder;

/** Retire les produits de DemoCatalogSeeder. Les catégories sont gardées : elles peuvent servir à de vrais produits. */
class DemoCatalogCleaner extends Seeder
{
    public function run(): void
    {
        DemoCatalogSeeder::refuseProduction();
        $removed = $archived = 0;

        foreach ($this->db->table('products')->like('sku', DemoCatalogSeeder::SKU, 'after')->get()->getResultArray() as $product) {
            $images = $this->db->table('product_images')->where('product_id', $product['id'])->get()->getResultArray();

            try {
                $this->db->table('products')->where('id', $product['id'])->delete();
            } catch (DatabaseException) {
                // Présent dans une demande ou une commande : on le masque sans toucher à l'historique.
                $this->db->table('products')->where('id', $product['id'])->update(['publication_status' => 'archived']);
                $archived++;

                continue;
            }

            foreach ($images as $image) {
                FileStore::deletePublicImage($image['image_url']);
            }
            $removed++;
        }

        CLI::write("{$removed} produit(s) de test supprimé(s), {$archived} archivé(s) car déjà utilisé(s).", 'green');
    }
}
