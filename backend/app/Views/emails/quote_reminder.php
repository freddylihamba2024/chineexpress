<?php
/**
 * Mise en page en tableaux et styles en ligne : seules formes comprises par toutes les messageries.
 * Variables : voir QuoteEmailService::reminder().
 */
$money = static fn (string $amount): string => number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $quote['currency_code'];
$count = static fn (int $number): string => number_format($number, 0, ',', "\u{00A0}");

$font  = "font-family:Inter,Roboto,'Helvetica Neue',Arial,sans-serif;";
$muted = "{$font}font-size:13px;line-height:19px;color:#5b6577;";
$body  = "{$font}font-size:14px;line-height:21px;color:#172033;";
$line  = 'border-bottom:1px solid #e5eaf1;padding:12px 0;';

$fees = array_filter(
    ['Marchandise' => $quote['merchandise_subtotal'], 'Frais de service' => $quote['service_fee'], 'Autres frais' => $quote['other_fees']],
    static fn (string $amount): bool => (float) $amount > 0,
);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>Devis <?= esc($quote['quote_number']) ?></title>
<style>
@media (max-width:560px){.pad{padding-left:18px!important;padding-right:18px!important}}
</style>
</head>
<body style="margin:0;padding:0;background:#f3f5f8;">
<div style="display:none;max-height:0;overflow:hidden;">À accepter avant le <?= esc($deadline) ?>. Total : <?= esc($money($quote['total_amount'])) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f8;"><tr><td align="center" style="padding:24px 10px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">

<tr><td class="pad" bgcolor="#142d50" style="background:#142d50;border-radius:16px 16px 0 0;border-bottom:4px solid #f26a38;padding:22px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td><img src="cid:logo.png" width="97" height="92" alt="Chine Express RDC" style="display:block;border:0;color:#ffffff;<?= $font ?>"></td>
<td align="right" style="<?= $font ?>font-size:13px;line-height:20px;color:#c9d5ea;">Devis<br><span style="font-size:17px;font-weight:700;color:#ffffff;white-space:nowrap;"><?= esc($quote['quote_number']) ?></span></td>
</tr></table>
</td></tr>

<tr><td class="pad" style="background:#ffffff;padding:30px 32px 28px;border-radius:0 0 16px 16px;">
<h1 style="margin:0 0 8px;<?= $font ?>font-size:25px;line-height:32px;font-weight:700;color:#142d50;">Votre devis expire bientôt</h1>
<p style="margin:0 0 18px;<?= $body ?>font-size:15px;line-height:23px;">Bonjour <strong><?= esc($firstName) ?></strong>, votre devis attend toujours votre réponse.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;"><tr><td style="background:#ffefd7;border-radius:8px;padding:13px 16px;<?= $body ?>">À accepter avant le <strong><?= esc($deadline) ?></strong>, heure de Kinshasa</td></tr></table>
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td bgcolor="#f26a38" style="background:#f26a38;border-radius:8px;">
<a href="<?= esc($url) ?>" style="display:inline-block;padding:13px 26px;<?= $font ?>font-size:15px;line-height:20px;font-weight:700;color:#172033;text-decoration:none;">Voir et accepter mon devis</a>
</td></tr></table>
</td></tr>

<tr><td style="padding-top:16px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e5eaf1;border-radius:12px;"><tr><td class="pad" style="padding:22px 32px;">
<h2 style="margin:0 0 6px;<?= $font ?>font-size:17px;line-height:24px;font-weight:700;color:#142d50;">Votre devis en résumé</h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<?php foreach ($items as $item): ?>
<tr>
<td valign="top" style="<?= $line . $body ?>word-break:break-word;"><strong><?= esc($item['description']) ?></strong><br><span style="<?= $muted ?>"><?= esc($count($item['quantity']) . ' × ' . $money($item['unit_price'])) ?></span></td>
<td align="right" valign="top" style="<?= $line . $body ?>padding-left:12px;white-space:nowrap;"><?= esc($money($item['line_total'])) ?></td>
</tr>
<?php endforeach ?>
<?php foreach ($fees as $label => $amount): ?>
<tr><td style="<?= $muted ?>padding-top:10px;"><?= esc($label) ?></td><td align="right" style="<?= $muted ?>padding-top:10px;white-space:nowrap;"><?= esc($money($amount)) ?></td></tr>
<?php endforeach ?>
</table>
</td></tr></table></td></tr>

<tr><td style="padding-top:12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#142d50;border-radius:12px;"><tr>
<td class="pad" style="padding:18px 32px;<?= $font ?>font-size:14px;line-height:20px;color:#ffffff;"><strong>Total du devis</strong><br><span style="font-size:12px;color:#c9d5ea;">Hors transport international<?= $quote['shipping_estimate'] === null ? '' : ', estimé à ' . esc($money($quote['shipping_estimate'])) ?></span></td>
<td class="pad" align="right" style="padding:18px 32px;<?= $font ?>font-size:21px;line-height:28px;font-weight:700;color:#ffffff;white-space:nowrap;"><?= esc($money($quote['total_amount'])) ?></td>
</tr></table></td></tr>

<tr><td align="center" class="pad" style="padding:24px 32px 8px;<?= $muted ?>font-size:12px;line-height:18px;">
Quelque chose à changer ? Demandez une révision depuis la page du devis.<br><br>
<strong style="color:#142d50;">Chine Express RDC</strong><br>Vous recevez cet e-mail car un devis attend votre réponse.
</td></tr>
</table>
</td></tr></table>
</body>
</html>
