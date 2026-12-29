<?php

namespace App\Modules\Authentication\Validation;

final class AuthRules
{
    /** 72 octets : limite de bcrypt. */
    public const PASSWORD = 'required|string|min_length[8]|max_byte[72]';

    public const REGISTER = [
        'account_type' => ['label' => 'type de compte', 'rules' => 'required|string|in_list[individual,business]'],
        'first_name'   => ['label' => 'prénom', 'rules' => 'required|string|max_length[100]'],
        'last_name'    => ['label' => 'nom', 'rules' => 'required|string|max_length[100]'],
        'company_name' => ['label' => 'entreprise', 'rules' => 'permit_empty|string|max_length[200]'],
        'phone'        => ['label' => 'téléphone', 'rules' => 'required|string|max_length[30]'],
        'email'        => ['label' => 'e-mail', 'rules' => 'permit_empty|string|max_length[190]|valid_email'],
        'password'     => ['label' => 'mot de passe', 'rules' => self::PASSWORD],
    ];

    public const LOGIN = [
        'identifier' => ['label' => 'identifiant', 'rules' => 'required|string|max_length[190]'],
        'password'   => ['label' => 'mot de passe', 'rules' => 'required|string|max_length[200]'],
    ];

    public const FORGOT = [
        'identifier' => ['label' => 'identifiant', 'rules' => 'required|string|max_length[190]'],
    ];

    public const RESET = [
        'identifier' => ['label' => 'identifiant', 'rules' => 'required|string|max_length[190]'],
        'code'       => ['label' => 'code', 'rules' => 'required|string|regex_match[/^\d{6}$/]'],
        'password'   => ['label' => 'mot de passe', 'rules' => self::PASSWORD],
    ];

    public const CODE = [
        'code' => ['label' => 'code', 'rules' => 'required|string|regex_match[/^\d{6}$/]'],
    ];

    public const PROFILE = [
        'first_name' => ['label' => 'prénom', 'rules' => 'required|string|max_length[100]'],
        'last_name'  => ['label' => 'nom', 'rules' => 'required|string|max_length[100]'],
        'email'      => ['label' => 'e-mail', 'rules' => 'permit_empty|string|max_length[190]|valid_email'],
    ];

    public const CHANGE_PASSWORD = [
        'current_password' => ['label' => 'mot de passe actuel', 'rules' => 'required|string|max_length[200]'],
        'password'         => ['label' => 'nouveau mot de passe', 'rules' => self::PASSWORD],
    ];
}
