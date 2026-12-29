<?php

namespace App\Modules\Notifications\Validation;

final class NotificationRules
{
    public const ANNOUNCE = [
        'user_id' => ['label' => 'client (vide : tous les clients)', 'rules' => 'permit_empty|is_natural_no_zero'],
        'title'   => ['label' => 'titre', 'rules' => 'required|string|max_length[200]'],
        'body'    => ['label' => 'message', 'rules' => 'required|string|max_length[2000]'],
    ];
}
