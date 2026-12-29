<?php

namespace App\Database\Seeds;

use App\Libraries\Slug;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Produits fictifs pour essayer le site, reconnaissables à leur référence « TEST- ».
 * Relancer ne crée pas de doublon. Pour les retirer : DemoCatalogCleaner.
 */
class DemoCatalogSeeder extends Seeder
{
    public const SKU = 'TEST-';

    private const IMAGES = ROOTPATH . '../docs/design/stitch/assets/';

    /** Nom => catégorie parente */
    private const CATEGORIES = [
        'Électronique' => null, 'Audio' => 'Électronique', 'Montres connectées' => 'Électronique', 'Énergie solaire' => null,
        'Maison & cuisine' => null, 'Mode & chaussures' => null, 'Sacs & accessoires' => null,
    ];

    /** Variante : nom, prix USD (null : sur devis), quantité minimale, paliers (quantité => prix). */
    private const PRODUCTS = [
        ['Casque Bluetooth ANC Pro', 'Audio', '4f7f6a3210d4', 'Réduction de bruit active, autonomie 40 h', ['Autonomie' => '40 h', 'Connexion' => 'Bluetooth 5.3'], [['Noir mat', '14.50', 5, [50 => '12.90', 200 => '11.80']], ['Blanc', '15.00', 10, [100 => '13.20']]]],
        ['Écouteurs sans fil, lot de 20', 'Audio', null, 'Lot pour revendeurs, boîtes individuelles', ['Contenu' => '20 paires'], [['Lot de 20', '195.00', 1, [10 => '180.00']]]],
        ['Enceinte portable étanche', 'Audio', null, null, ['Protection' => 'IPX7'], [['Bleu', '19.90', 3, []], ['Rouge', '19.90', 3, []]]],
        ['Montre connectée AMOLED Série 9', 'Montres connectées', '8bdddce6743d', 'Écran AMOLED, bracelet en silicone', ['Écran' => 'AMOLED 45 mm'], [['Bracelet orange', '22.00', 10, [50 => '19.00', 100 => '17.50']], ['Bracelet noir', '21.00', 10, [100 => '17.00']]]],
        ['Kit solaire portable 500 W', 'Énergie solaire', '8eb3fc455d89', 'Station et panneau pliable 120 W', ['Capacité' => '512 Wh', 'Sortie' => '220 V'], [['Prise 220 V', '165.00', 2, [10 => '152.00', 30 => '142.00']]]],
        ['Projecteur LED solaire 200 W', 'Énergie solaire', 'db156aa14fc8', 'Éclairage extérieur avec télécommande', ['Protection' => 'IP67'], [['200 W', '18.50', 10, [50 => '14.90']]]],
        ['Groupe solaire industriel sur mesure', 'Énergie solaire', null, 'Puissance étudiée selon votre besoin', [], [['Sur mesure', null, 1, []]]],
        ['Blender professionnel inox 2200 W', 'Maison & cuisine', '4fe698fb07ed', 'Bol de 2 litres, lames en inox', ['Puissance' => '2200 W', 'Capacité' => '2 L'], [['Inox', '34.00', 1, [4 => '31.00', 20 => '27.50']]]],
        ['Set de 6 casseroles antiadhésives', 'Maison & cuisine', null, 'Compatible gaz et induction', ['Matière' => 'Aluminium'], [['Set complet', '28.00', 4, []]]],
        ['Baskets running mesh', 'Mode & chaussures', '0ce22ff6f2ba', 'Semelle souple, tissu respirant', ['Matière' => 'Mesh'], [['Pointure 40', '16.00', 12, [60 => '12.40']], ['Pointure 42', '16.00', 12, [60 => '12.40']], ['Pointure 44', '16.50', 12, []]]],
        ['T-shirt coton uni, à personnaliser', 'Mode & chaussures', null, 'Votre logo sur demande', ['Matière' => '100 % coton'], [['Taille M', '3.20', 50, [500 => '2.40']], ['Taille L', '3.20', 50, [500 => '2.40']]]],
        ['Sac cabas structuré femme', 'Sacs & accessoires', 'a6e79735cf0b', 'Similicuir, fermeture à glissière', ['Matière' => 'Similicuir'], [['Marron', '13.20', 10, [50 => '9.80']]]],
    ];

    public function run(): void
    {
        self::refuseProduction();
        $created = 0;

        foreach (self::PRODUCTS as $index => $product) {
            $sku = sprintf('%s%02d', self::SKU, $index + 1);

            if ($this->db->table('products')->where('sku', $sku)->countAllResults() > 0) {
                // Archivé par DemoCatalogCleaner parce qu'une demande le contient : le remettre en ligne.
                $this->db->table('products')->where('sku', $sku)->update(['publication_status' => 'published']);

                continue;
            }

            // Copiée avant la transaction : une image illisible n'interrompt rien.
            $image = $product[2] === null ? null : $this->image($product[2]);
            $this->db->transException(true)->transStart();
            $this->add($sku, $product, $image);
            $this->db->transComplete();
            $created++;
        }

        CLI::write("{$created} produit(s) de test créé(s).", 'green');
    }

    public static function refuseProduction(): void
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('Les produits de test sont interdits en production.');
        }
    }

    /** @param array{string, string, ?string, ?string, array<string, string>, list<array{string, ?string, int, array<int, string>}>} $product */
    private function add(string $sku, array $product, ?string $image): void
    {
        [$name, $category, , $summary, $attributes, $variants] = $product;

        $this->db->table('products')->insert([
            'category_id'        => $this->category($category),
            'sku'                => $sku,
            'name'               => $name,
            'slug'               => Slug::unique($name, 220, fn (string $slug): bool => $this->db->table('products')->where('slug', $slug)->countAllResults() > 0),
            'short_description'  => $summary,
            'description'        => "Produit fictif, créé pour essayer le site.\nIl ne peut pas être commandé réellement.",
            'publication_status' => 'published',
            'published_at'       => gmdate('Y-m-d H:i:s'),
        ]);
        $productId = $this->db->insertID();

        if ($image !== null) {
            $this->db->table('product_images')->insert(['product_id' => $productId, 'image_url' => $image, 'alt_text' => $name, 'is_primary' => 1]);
        }

        foreach ($attributes as $label => $value) {
            $code = Slug::unique($label, 100, static fn (): bool => false);
            $this->db->table('product_attributes')->ignore(true)->insert(['name' => $label, 'code' => $code]);
            $attribute = $this->db->table('product_attributes')->where('code', $code)->get()->getRowArray();
            $this->db->table('product_attribute_values')->insert(['product_id' => $productId, 'attribute_id' => $attribute['id'], 'value' => $value]);
        }

        foreach ($variants as [$variant, $price, $minimum, $tiers]) {
            $this->db->table('product_variants')->insert([
                'product_id' => $productId, 'variant_name' => $variant, 'indicative_price' => $price, 'currency_code' => 'USD', 'minimum_order_quantity' => $minimum,
            ]);
            $variantId = $this->db->insertID();

            foreach ($tiers as $quantity => $unitPrice) {
                $this->db->table('product_price_tiers')->insert(['variant_id' => $variantId, 'min_quantity' => $quantity, 'unit_price' => $unitPrice]);
            }
        }
    }

    /** Réutilise une catégorie du même nom si elle existe déjà. */
    private function category(string $name): int
    {
        $row = $this->db->table('categories')->where('name', $name)->get()->getRowArray();

        if ($row !== null) {
            return (int) $row['id'];
        }

        $parent = self::CATEGORIES[$name];
        $this->db->table('categories')->insert([
            'parent_id' => $parent === null ? null : $this->category($parent),
            'name'      => $name,
            'slug'      => Slug::unique($name, 150, fn (string $slug): bool => $this->db->table('categories')->where('slug', $slug)->countAllResults() > 0),
        ]);

        return (int) $this->db->insertID();
    }

    /** Photo des maquettes, réduite pour le web. */
    private function image(string $asset): ?string
    {
        $source = @imagecreatefromjpeg(self::IMAGES . $asset . '.jpg');

        if ($source === false) {
            return null;
        }

        if (! is_dir(FCPATH . 'media/products')) {
            mkdir(FCPATH . 'media/products', 0o755, true);
        }

        $path = 'media/products/' . md5(self::SKU . $asset) . '.webp';

        return imagewebp(imagescale($source, 900), FCPATH . $path, 78) ? '/' . $path : null;
    }
}
