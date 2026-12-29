<?php

namespace App\Modules\Categories\Validation;

final class CategoryRules
{
    public const SAVE = [
        'name'        => ['label' => 'nom', 'rules' => 'required|string|max_length[120]'],
        'parent_id'   => ['label' => 'catégorie parente', 'rules' => 'permit_empty|is_natural_no_zero'],
        'description' => ['label' => 'description', 'rules' => 'permit_empty|string|max_length[2000]'],
        'sort_order'  => ['label' => 'ordre', 'rules' => 'permit_empty|is_natural|less_than_equal_to[100000]'],
        'status'      => ['label' => 'statut', 'rules' => 'permit_empty|string|in_list[active,inactive]'],
    ];
}
