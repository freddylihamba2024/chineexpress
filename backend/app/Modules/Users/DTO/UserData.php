<?php

namespace App\Modules\Users\DTO;

/** Champs d'un compte visibles par son titulaire ou par un administrateur. */
final class UserData
{
    /**
     * @param array<string, mixed> $row
     * @param list<string>         $roles
     *
     * @return array<string, mixed>
     */
    public static function from(array $row, array $roles): array
    {
        return [
            'id'             => (int) $row['id'],
            'first_name'     => $row['first_name'],
            'last_name'      => $row['last_name'],
            'email'          => $row['email'],
            'phone'          => $row['phone'],
            'account_type'   => $row['account_type'],
            'status'         => $row['status'],
            'email_verified' => $row['email_verified_at'] !== null,
            'phone_verified' => $row['phone_verified_at'] !== null,
            'roles'          => $roles,
            'last_login_at'  => $row['last_login_at'],
            'created_at'     => $row['created_at'],
        ];
    }
}
