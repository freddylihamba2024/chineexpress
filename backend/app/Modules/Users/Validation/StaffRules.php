<?php

namespace App\Modules\Users\Validation;

final class StaffRules
{
    public const INVITE = [
        'first_name' => ['label' => 'prénom', 'rules' => 'required|string|max_length[100]'],
        'last_name'  => ['label' => 'nom', 'rules' => 'required|string|max_length[100]'],
        'phone'      => ['label' => 'téléphone', 'rules' => 'required|string|max_length[30]'],
        'email'      => ['label' => 'e-mail', 'rules' => 'required|string|max_length[190]|valid_email'],
        'roles'      => ['label' => 'rôles', 'rules' => 'required|code_list'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[active,suspended,closed]'],
    ];

    public const ROLES = [
        'roles' => ['label' => 'rôles', 'rules' => 'required|code_list'],
    ];

    /** Une liste vide est permise : elle retire toutes les permissions. */
    public const PERMISSIONS = [
        'permissions' => ['label' => 'permissions', 'rules' => 'field_exists|code_list'],
    ];
}
