<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** API officielle WhatsApp Cloud (Meta). Les identifiants se placent dans .env. */
class WhatsApp extends BaseConfig
{
    public string $baseUrl = 'https://graph.facebook.com';

    public string $apiVersion = 'v27.0';

    /** Jeton permanent d'un utilisateur système Meta. */
    public string $accessToken = '';

    /** Identifiant du numéro d'envoi, et non le numéro lui-même. */
    public string $phoneNumberId = '';

    /** Modèle de catégorie « Authentication » avec un bouton « Copier le code ». */
    public string $codeTemplate = 'code_verification';

    /** Modèle de catégorie « Utility » à deux variables : titre, message. Vide : pas de notification WhatsApp. */
    public string $notificationTemplate = '';

    public string $language = 'fr';
}
