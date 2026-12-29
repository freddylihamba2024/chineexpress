<?php

namespace App\Modules\Customers\Validation;

final class CustomerRules
{
    public const ADDRESS = [
        'label'           => ['label' => 'libellé', 'rules' => 'permit_empty|string|max_length[80]'],
        'recipient_name'  => ['label' => 'destinataire', 'rules' => 'required|string|max_length[160]'],
        'recipient_phone' => ['label' => 'téléphone', 'rules' => 'required|string|max_length[30]'],
        'address_line1'   => ['label' => 'adresse', 'rules' => 'required|string|max_length[255]'],
        'address_line2'   => ['label' => "complément d'adresse", 'rules' => 'permit_empty|string|max_length[255]'],
        'landmark'        => ['label' => 'point de repère', 'rules' => 'permit_empty|string|max_length[255]'],
        'postal_code'     => ['label' => 'code postal', 'rules' => 'permit_empty|string|max_length[30]'],
        'country_id'      => ['label' => 'pays (RDC par défaut)', 'rules' => 'permit_empty|is_natural_no_zero'],
        'province_id'     => ['label' => 'province', 'rules' => 'permit_empty|is_natural_no_zero'],
        'city_id'         => ['label' => 'ville', 'rules' => 'permit_empty|is_natural_no_zero'],
        'address_type'    => ['label' => 'type', 'rules' => 'permit_empty|string|in_list[billing,delivery,other]'],
        'is_default'      => ['label' => 'adresse par défaut', 'rules' => 'permit_empty|boolean'],
    ];

    public const COMPANY = [
        'company_name' => ['label' => 'entreprise', 'rules' => 'required|string|max_length[200]'],
        'rccm_number'  => ['label' => 'RCCM', 'rules' => 'permit_empty|string|max_length[80]'],
        'tax_number'   => ['label' => 'numéro impôt', 'rules' => 'permit_empty|string|max_length[80]'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[active,suspended,closed]'],
    ];
}
