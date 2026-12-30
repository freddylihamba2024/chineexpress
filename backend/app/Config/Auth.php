<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Auth extends BaseConfig
{
    /** Clé HS256, 32 caractères minimum. À définir dans .env (auth.jwtSecret). */
    public string $jwtSecret = '';

    public string $issuer = 'chine-express-rdc';

    /** 15 minutes, conservé en mémoire par l'interface. */
    public int $accessTtl = 900;

    /** 30 jours, dans un cookie HttpOnly renouvelé à chaque usage. */
    public int $refreshTtl = 2_592_000;

    public string $cookieName = 'ce_refresh';

    public string $cookiePath = '/api/v1/auth';

    /** « None » seulement si l'API et l'interface sont sur deux domaines différents. */
    public string $cookieSameSite = 'Strict';

    /** Les comptes créés depuis cette date (UTC) confirment un e-mail ou un téléphone avant une demande de devis. */
    public string $contactCheckSince = '2026-12-31 00:00:00';
}
