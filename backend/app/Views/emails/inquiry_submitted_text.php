<?php
/** Version texte de inquiry_submitted.php. */
$money = static fn (string $amount, string $currency): string => number_format((float) $amount, 2, ',', ' ') . ' ' . $currency;
$lines = $forCustomer
    ? ["Bonjour {$customer['first_name']},", '', "Votre demande de devis {$number} est bien reçue. Notre équipe l'étudie et vous enverra un devis.", "Suivre ma demande : {$url}", '']
    : ["Nouvelle demande de devis {$number}", "Reçue le {$submittedAt}, heure de Kinshasa", "Ouvrir la demande : {$url}", ''];

array_push($lines, $forCustomer ? 'VOS COORDONNÉES' : 'CLIENT', $customerName, ...array_filter([$company['company_name'], $customer['phone'], $customer['email'], "Devise souhaitée : {$currency}"]));

if ($address !== null) {
    array_push($lines, '', 'LIVRAISON', "{$address['recipient_name']}, {$address['recipient_phone']}", implode(', ', array_filter([
        $address['address_line1'], $address['address_line2'], $address['landmark'], $address['city'], $address['province'], $address['country'],
    ])));
}

if ($title !== null || $message !== null) {
    array_push($lines, '', 'MESSAGE', ...array_filter([$title, $message]));
}

array_push($lines, '', 'PRODUITS');

foreach ($items as $item) {
    $lines[] = "- {$item['product_name']} × {$item['quantity']}";

    if ($item['unit_price'] !== null) {
        $lines[] = "  Prix indicatif : {$money($item['unit_price'], $item['currency'])} l'unité, {$money($item['line_total'], $item['currency'])} au total";
    }

    foreach ($item['specifications'] ?? [] as $name => $wanted) {
        $lines[] = "  {$name} : " . (is_array($wanted) ? implode(', ', array_filter($wanted, is_scalar(...))) : $wanted);
    }

    if (($sku = $item['variant']['sku'] ?? $item['product']['sku'] ?? null) !== null) {
        $lines[] = "  Référence : {$sku}";
    }

    if ($item['reference_url'] !== null) {
        $lines[] = "  Lien fourni : {$item['reference_url']}";
    }

    if ($item['note'] !== null) {
        $lines[] = "  Remarque : {$item['note']}";
    }
}

if ($total !== null) {
    array_push($lines, '', "Total indicatif, hors frais et transport : {$money($total, 'USD')}" . ($unpriced > 0 ? " ({$unpriced} sans prix, non compté)" : ''));
}

if ($files !== []) {
    array_push($lines, '', 'Fichiers joints : ' . implode(', ', $files));
}

echo implode("\n", $lines);
