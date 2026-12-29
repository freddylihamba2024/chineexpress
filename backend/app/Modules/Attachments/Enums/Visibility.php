<?php

namespace App\Modules\Attachments\Enums;

/** Qui peut lire le fichier, en plus de l'équipe autorisée. */
enum Visibility: string
{
    case Customer = 'customer';
    case Partner  = 'partner';
    case Internal = 'internal';
}
