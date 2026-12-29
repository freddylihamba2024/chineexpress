<?php

namespace App\Modules\Support\Validation;

final class ConversationRules
{
    public const MESSAGE = [
        'message' => ['label' => 'message', 'rules' => 'required|string|max_length[5000]'],
    ];

    public const OPEN = [
        'subject'  => ['label' => 'sujet', 'rules' => 'required|string|max_length[200]'],
        'order_id' => ['label' => 'commande', 'rules' => 'permit_empty|is_natural_no_zero'],
    ] + self::MESSAGE;

    public const ASSIGN = [
        'assigned_to' => ['label' => 'agent (vide : personne)', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[open,pending,closed]'],
    ];
}
