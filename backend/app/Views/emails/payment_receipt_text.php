<?php
/** Version texte de payment_receipt.php. */
$money = static fn (string $amount, string $code): string => number_format((float) $amount, 2, ',', ' ') . ' ' . $code;

echo implode("\n", array_filter([
    "Merci {$firstName}, votre paiement est confirmé. Votre reçu en PDF est joint à cet e-mail.",
    '',
    "Montant reçu : {$money($payment['amount'], $payment['currency_code'])}",
    "Commande : {$payment['order_number']}",
    "Pour : {$purpose}",
    "Date du paiement : {$paidOn}",
    "Moyen de paiement : {$payment['method']}",
    $payment['transaction_reference'] === null ? null : "Référence : {$payment['transaction_reference']}",
    'Reste à payer, ' . mb_strtolower($purpose) . " : {$money($due, $currency)}",
    '',
    "Voir mon paiement : {$url}",
    '',
    "Ce montant n'est pas celui que vous avez payé ? Écrivez-nous depuis votre compte.",
], static fn (?string $line): bool => $line !== null));
