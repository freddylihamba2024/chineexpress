<?php

namespace App\Commands;

use App\Exceptions\ApiException;
use App\Modules\Authentication\Validation\AuthRules;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class CreateSuperAdmin extends BaseCommand
{
    protected $group       = 'Chine Express';
    protected $name        = 'user:create-admin';
    protected $description = 'Crée un compte super administrateur (questions interactives).';

    public function run(array $params): int
    {
        $data = [
            'first_name'   => CLI::prompt('Prénom', null, 'required|max_length[100]'),
            'last_name'    => CLI::prompt('Nom', null, 'required|max_length[100]'),
            'phone'        => CLI::prompt('Téléphone (ex. +243812345678)', null, 'required|max_length[30]'),
            'email'        => CLI::prompt('E-mail', null, 'required|valid_email|max_length[190]'),
            'account_type' => 'staff',
        ];

        $data['password'] = $this->askPassword();
        $validation       = service('validation')->setRules(['password' => ['label' => 'mot de passe', 'rules' => AuthRules::PASSWORD]]);

        if (! $validation->run(['password' => $data['password']])) {
            CLI::error(implode(' ', $validation->getErrors()));

            return EXIT_ERROR;
        }

        try {
            $id = AccountService::create()->open($data, [Role::SuperAdmin]);
        } catch (ApiException $e) {
            CLI::error(implode(' ', $e->fields) ?: $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write("Super administrateur créé (n° {$id}).", 'green');

        return EXIT_SUCCESS;
    }

    /** Masque la saisie quand le terminal le permet. */
    private function askPassword(): string
    {
        $hidden = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);

        if ($hidden) {
            system('stty -echo');
        }

        try {
            CLI::print('Mot de passe (8 caractères minimum) : ');

            return rtrim((string) fgets(STDIN), "\r\n");
        } finally {
            if ($hidden) {
                system('stty echo');
            }

            CLI::newLine();
        }
    }
}
