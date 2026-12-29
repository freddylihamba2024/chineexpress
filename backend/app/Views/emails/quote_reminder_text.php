<?php
/** Version texte de quote_reminder.php. */
$money = static fn (string $amount): string => number_format((float) $amount, 2, ',', ' ') . ' ' . $quote['currency_code'];
$lines = [
    "Bonjour {$firstName},",
    '',
    "Votre devis {$quote['quote_number']} attend toujours votre réponse.",
    "À accepter avant le {$deadline}, heure de Kinshasa.",
    "Voir et accepter mon devis : {$url}",
    '',
];

foreach ($items as $item) {
    $lines[] = "- {$item['description']} : {$item['quantity']} × {$money($item['unit_price'])} = {$money($item['line_total'])}";
}

array_push($lines, '', "Total du devis, hors transport international : {$money($quote['total_amount'])}");

echo implode("\n", $lines);
