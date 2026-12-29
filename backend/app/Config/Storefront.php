<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Storefront extends BaseConfig
{
    /** Adresse publique du site. Vide : app.baseURL. */
    public string $publicUrl = '';

    /** Page construite par le frontend. Vide : ../frontend/dist/index.html. */
    public string $indexFile = '';

    /** Adresse complète d'une page du site. */
    public function url(string $path): string
    {
        return rtrim($this->publicUrl !== '' ? $this->publicUrl : config(App::class)->baseURL, '/') . $path;
    }
}
