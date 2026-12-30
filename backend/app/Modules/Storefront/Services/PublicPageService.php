<?php

namespace App\Modules\Storefront\Services;

use App\Modules\Categories\Services\CategoryService;
use App\Modules\Products\Services\CatalogService;
use Config\Storefront;

/**
 * Les robots de WhatsApp et de Facebook n'exécutent pas JavaScript :
 * les informations du produit doivent être écrites dans la page envoyée.
 */
final class PublicPageService
{
    private const PAGES = ['/', '/catalogue', '/grossistes', '/calculateur-fret', '/aide', '/conditions', '/confidentialite'];

    private const META = '/<!-- meta:start -->.*?<!-- meta:end -->/s';

    public function __construct(
        private readonly CatalogService $catalog,
        private readonly CategoryService $categories,
        private readonly Storefront $config,
    ) {
    }

    public static function create(): self
    {
        return new self(CatalogService::create(), CategoryService::create(), config(Storefront::class));
    }

    public function sitemap(): string
    {
        $entries = array_map(fn (string $path): string => $this->entry($path), self::PAGES);

        foreach ($this->categories->publicList() as $category) {
            $entries[] = $this->entry('/catalogue?categorie=' . rawurlencode($category['slug']));
        }

        foreach ($this->catalog->publishedPages() as $product) {
            $entries[] = $this->entry('/produits/' . rawurlencode($product['slug']), substr($product['updated_at'], 0, 10));
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" . implode("\n", $entries) . "\n</urlset>\n";
    }

    public function product(string $slug): string
    {
        $product     = $this->catalog->product($slug);
        $title       = $product['name'] . ' | Chine Express RDC';
        $description = $product['short_description'] ?? "{$product['name']} : prix indicatif et devis depuis la Chine vers la RDC.";
        $url         = $this->url('/produits/' . rawurlencode($product['slug']));
        $image       = $this->mainImage($product['images']);

        $tags = [
            '<title>' . self::escape($title) . '</title>',
            '<meta name="description" content="' . self::escape($description) . '" />',
            '<link rel="canonical" href="' . self::escape($url) . '" />',
            self::property('og:type', 'product'),
            self::property('og:site_name', 'Chine Express RDC'),
            self::property('og:locale', 'fr_CD'),
            self::property('og:title', $title),
            self::property('og:description', $description),
            self::property('og:url', $url),
        ];

        if ($image !== null) {
            $tags[] = self::property('og:image', $image);
            $tags[] = '<meta name="twitter:card" content="summary_large_image" />';
        }

        return $this->page($tags);
    }

    public function missing(): string
    {
        return $this->page(['<title>Produit introuvable | Chine Express RDC</title>', '<meta name="robots" content="noindex" />']);
    }

    /** @param list<string> $tags */
    private function page(array $tags): string
    {
        $file = $this->config->indexFile !== '' ? $this->config->indexFile : ROOTPATH . '../frontend/dist/index.html';
        $html = is_file($file) ? (string) file_get_contents($file) : '';

        if (preg_match(self::META, $html) !== 1) {
            log_message('error', 'Page du frontend absente ou sans repères « meta » : {file}', ['file' => $file]);
            $html = '<!doctype html><html lang="fr"><head><meta charset="UTF-8" /><!-- meta:start --><!-- meta:end --></head><body></body></html>';
        }

        return (string) preg_replace_callback(self::META, static fn (): string => implode("\n    ", $tags), $html, 1);
    }

    /** @param list<array<string, mixed>> $images */
    private function mainImage(array $images): ?string
    {
        $image = array_column($images, 'url', 'is_primary')[1] ?? $images[0]['url'] ?? null;

        return $image === null || preg_match('#^https?://#', $image) === 1 ? $image : $this->url($image);
    }

    private function entry(string $path, ?string $updatedOn = null): string
    {
        return '  <url><loc>' . self::escape($this->url($path)) . '</loc>' . ($updatedOn === null ? '' : "<lastmod>{$updatedOn}</lastmod>") . '</url>';
    }

    private function url(string $path): string
    {
        return $this->config->url($path);
    }

    private static function property(string $name, string $content): string
    {
        return '<meta property="' . $name . '" content="' . self::escape($content) . '" />';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
