<?php

namespace App\Modules\Payments\Validation;

final class PaymentRules
{
    /** Jamais de numéro de carte ni de code secret : seulement la référence de la transaction. */
    public const DECLARE = [
        'purpose'               => ['label' => 'objet', 'rules' => 'permit_empty|string|in_list[merchandise,shipping]'],
        'payment_method_id'     => ['label' => 'moyen de paiement', 'rules' => 'required|is_natural_no_zero'],
        'amount'                => ['label' => 'montant', 'rules' => 'required|positive_money'],
        'currency_code'         => ['label' => 'devise', 'rules' => 'required|string|in_list[USD,CDF]'],
        'transaction_reference' => ['label' => 'référence de la transaction', 'rules' => 'permit_empty|string|max_length[190]'],
        'paid_at'               => ['label' => 'date du paiement', 'rules' => 'permit_empty|iso_date'],
    ];

    public const REJECT = [
        'reason' => ['label' => 'motif communiqué au client', 'rules' => 'required|string|max_length[500]'],
    ];

    public const REFUND = [
        'amount' => ['label' => 'montant, dans la devise du paiement', 'rules' => 'required|positive_money'],
        'reason' => ['label' => 'motif', 'rules' => 'required|string|max_length[1000]'],
    ];

    public const REFUND_STATUS = [
        'status'             => ['label' => 'statut', 'rules' => 'required|string|in_list[approved,rejected,processing,completed,failed]'],
        'external_reference' => ['label' => 'référence du versement', 'rules' => 'permit_empty|string|max_length[190]'],
    ];
}
