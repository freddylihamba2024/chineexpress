<?php

namespace App\Modules\Procurement\Validation;

final class PurchaseRules
{
    public const SAVE = [
        'supplier_id'              => ['label' => 'fournisseur', 'rules' => 'required|is_natural_no_zero'],
        'currency_code'            => ['label' => 'devise', 'rules' => 'required|string|in_list[CNY,USD]'],
        'supplier_shipping_cost'   => ['label' => 'transport en Chine', 'rules' => 'permit_empty|money'],
        'supplier_order_reference' => ['label' => 'référence chez le fournisseur', 'rules' => 'permit_empty|string|max_length[160]'],
        'expected_ready_at'        => ['label' => 'date prévue', 'rules' => 'permit_empty|iso_date'],
        'partner_id'               => ['label' => 'partenaire Chine', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const ITEM = [
        'order_item_id' => ['label' => 'article de la commande', 'rules' => 'required|is_natural_no_zero'],
        'description'   => ['label' => 'description', 'rules' => 'permit_empty|string|max_length[500]'],
        'quantity'      => ['label' => 'quantité', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
        'unit_cost'     => ['label' => 'coût unitaire', 'rules' => 'required|positive_money'],
    ];

    public const ASSIGN = [
        'partner_id' => ['label' => 'partenaire Chine (vide : personne)', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[draft,pending_approval,approved,sent,in_progress,received,cancelled]'],
        'note'   => ['label' => 'note', 'rules' => 'permit_empty|string|max_length[1000]'],
    ];

    public const STEP = [
        'step'                     => ['label' => 'étape', 'rules' => 'required|string|in_list[pending,supplier_payment,supplier_confirmed,in_preparation,goods_ready,awaiting_shipment,shipped,issue]'],
        'note'                     => ['label' => 'note', 'rules' => 'permit_empty|string|max_length[1000]'],
        'expected_ready_at'        => ['label' => 'date prévue', 'rules' => 'permit_empty|iso_date'],
        'supplier_order_reference' => ['label' => 'référence chez le fournisseur', 'rules' => 'permit_empty|string|max_length[160]'],
    ];

    public const FILE = [
        'visible_to_partner' => ['label' => 'visible par le partenaire', 'rules' => 'permit_empty|boolean'],
    ];

    public const DISBURSEMENT = [
        'amount'                => ['label' => "montant, dans la devise de l'achat", 'rules' => 'required|positive_money'],
        'payment_method'        => ['label' => 'moyen', 'rules' => 'permit_empty|string|max_length[60]'],
        'recipient_reference'   => ['label' => 'compte du bénéficiaire', 'rules' => 'permit_empty|string|max_length[160]'],
        'transaction_reference' => ['label' => 'référence du versement', 'rules' => 'permit_empty|string|max_length[160]'],
    ];

    public const DISBURSEMENT_STATUS = [
        'status'                => ['label' => 'statut', 'rules' => 'required|string|in_list[processing,successful,failed,reversed]'],
        'transaction_reference' => ['label' => 'référence du versement', 'rules' => 'permit_empty|string|max_length[160]'],
    ];
}
