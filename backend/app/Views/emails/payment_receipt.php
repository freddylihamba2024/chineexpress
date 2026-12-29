<?php
/**
 * Mise en page en tableaux et styles en ligne : seules formes comprises par toutes les messageries.
 * Variables : voir PaymentEmailService::receipt().
 */
$money  = static fn (string $amount, string $code): string => number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $code;
$amount = $money($payment['amount'], $payment['currency_code']);

$font  = "font-family:Inter,Roboto,'Helvetica Neue',Arial,sans-serif;";
$muted = "{$font}font-size:13px;line-height:19px;color:#5b6577;";
$body  = "{$font}font-size:14px;line-height:21px;color:#172033;";
$line  = 'border-bottom:1px solid #e5eaf1;padding:11px 0;';

$rows = array_filter([
    'Pour'              => $purpose,
    'Date du paiement'  => $paidOn,
    'Moyen de paiement' => $payment['method'],
    'Référence'         => $payment['transaction_reference'],
    'Valeur en dollars' => $payment['currency_code'] !== 'USD' && $payment['order_currency_amount'] !== null ? $money($payment['order_currency_amount'], 'USD') : null,
]);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>Paiement <?= esc($payment['payment_number']) ?></title>
<style>
@media (max-width:560px){.pad{padding-left:18px!important;padding-right:18px!important}}
</style>
</head>
<body style="margin:0;padding:0;background:#f3f5f8;">
<div style="display:none;max-height:0;overflow:hidden;">Nous avons bien reçu <?= esc($amount) ?>. Votre reçu est joint.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f8;"><tr><td align="center" style="padding:24px 10px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">

<tr><td class="pad" bgcolor="#142d50" style="background:#142d50;border-radius:16px 16px 0 0;border-bottom:4px solid #f26a38;padding:22px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td><img src="cid:logo.png" width="97" height="92" alt="Chine Express RDC" style="display:block;border:0;color:#ffffff;<?= $font ?>"></td>
<td align="right" style="<?= $font ?>font-size:13px;line-height:20px;color:#c9d5ea;">Commande<br><span style="font-size:17px;font-weight:700;color:#ffffff;white-space:nowrap;"><?= esc($payment['order_number']) ?></span></td>
</tr></table>
</td></tr>

<tr><td class="pad" style="background:#ffffff;padding:30px 32px 28px;border-radius:0 0 16px 16px;">
<h1 style="margin:0 0 8px;<?= $font ?>font-size:25px;line-height:32px;font-weight:700;color:#142d50;">Paiement bien reçu</h1>
<p style="margin:0 0 18px;<?= $body ?>font-size:15px;line-height:23px;">Merci <strong><?= esc($firstName) ?></strong>, votre paiement est confirmé. Votre reçu en PDF est joint à cet e-mail.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:12px;"><tr><td style="background:#dff3e6;border-radius:8px;padding:15px 18px;<?= $font ?>font-size:13px;line-height:19px;color:#14532d;">Montant reçu<br><strong style="font-size:25px;line-height:33px;"><?= esc($amount) ?></strong></td></tr></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:22px;">
<?php foreach ($rows as $label => $value): ?>
<tr><td valign="top" style="<?= $line . $muted ?>"><?= esc($label) ?></td><td align="right" valign="top" style="<?= $line . $body ?>padding-left:12px;font-weight:700;word-break:break-word;"><?= esc($value) ?></td></tr>
<?php endforeach ?>
<tr><td valign="top" style="<?= $line . $body ?>">Reste à payer, <?= esc(mb_strtolower($purpose)) ?></td><td align="right" valign="top" style="<?= $line . $body ?>padding-left:12px;font-weight:700;white-space:nowrap;"><?= esc($money($due, $currency)) ?></td></tr>
</table>
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td bgcolor="#f26a38" style="background:#f26a38;border-radius:8px;">
<a href="<?= esc($url) ?>" style="display:inline-block;padding:13px 26px;<?= $font ?>font-size:15px;line-height:20px;font-weight:700;color:#172033;text-decoration:none;">Voir mon paiement</a>
</td></tr></table>
</td></tr>

<tr><td align="center" class="pad" style="padding:24px 32px 8px;<?= $muted ?>font-size:12px;line-height:18px;">
Ce montant n'est pas celui que vous avez payé ? Écrivez-nous depuis votre compte.<br><br>
<strong style="color:#142d50;">Chine Express RDC</strong><br>Vous recevez cet e-mail car notre équipe a confirmé votre paiement.
</td></tr>
</table>
</td></tr></table>
</body>
</html>
