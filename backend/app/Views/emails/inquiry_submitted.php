<?php
/**
 * Mise en page en tableaux et styles en ligne : seules formes comprises par toutes les messageries.
 * Variables : voir InquiryEmailService::submitted().
 */
$money  = static fn (string $amount, string $currency): string => number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $currency;
$count  = static fn (int $number): string => number_format($number, 0, ',', "\u{00A0}");
$weight = static fn (string $kg): string => rtrim(rtrim(number_format((float) $kg, 3, ',', "\u{00A0}"), '0'), ',') . "\u{00A0}kg";
$plural = static fn (int $number, string $one, string $many): string => $count($number) . "\u{00A0}" . ($number > 1 ? $many : $one);
$value  = static fn (mixed $v): string => is_array($v) ? implode(', ', array_filter($v, is_scalar(...))) : (string) $v;

$font  = "font-family:Inter,Roboto,'Helvetica Neue',Arial,sans-serif;";
$muted = "{$font}font-size:13px;line-height:19px;color:#5b6577;";
$body  = "{$font}font-size:14px;line-height:21px;color:#172033;";
$head  = "{$font}font-size:17px;line-height:24px;font-weight:700;color:#142d50;";
$card  = 'background:#ffffff;border:1px solid #e5eaf1;border-radius:12px;';

$fact = static fn (string $label, string $content): string => '<tr><td width="38%" valign="top" style="' . $muted . 'padding:3px 10px 3px 0;">' . esc($label)
    . '</td><td valign="top" style="' . $body . 'font-size:13px;line-height:19px;padding:3px 0;word-break:break-word;">' . $content . '</td></tr>';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>Demande <?= esc($number) ?></title>
<style>
@media (max-width:560px){
.pad{padding-left:18px!important;padding-right:18px!important}
.col{display:block!important;width:100%!important;box-sizing:border-box;padding-left:0!important;padding-right:0!important}
.gap{padding-top:18px!important}
.pic,.pic img{width:72px!important;height:72px!important}
}
</style>
</head>
<body style="margin:0;padding:0;background:#f3f5f8;">
<div style="display:none;max-height:0;overflow:hidden;"><?= esc($plural(count($items), 'produit', 'produits') . ', ' . $plural($units, 'unité', 'unités') . ($total === null ? '' : ', environ ' . $money($total, 'USD'))) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f8;"><tr><td align="center" style="padding:24px 10px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">

<tr><td class="pad" bgcolor="#142d50" style="background:#142d50;border-radius:16px 16px 0 0;border-bottom:4px solid #f26a38;padding:22px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td><img src="cid:logo.png" width="97" height="92" alt="Chine Express RDC" style="display:block;border:0;color:#ffffff;<?= $font ?>"></td>
<td align="right" style="<?= $font ?>font-size:13px;line-height:20px;color:#c9d5ea;">Dossier<br><span style="font-size:17px;font-weight:700;color:#ffffff;white-space:nowrap;"><?= esc($number) ?></span></td>
</tr></table>
</td></tr>

<tr><td class="pad" style="background:#ffffff;padding:30px 32px 28px;border-radius:0 0 16px 16px;">
<h1 style="margin:0 0 8px;<?= $font ?>font-size:25px;line-height:32px;font-weight:700;color:#142d50;"><?= $forCustomer ? 'Votre demande est bien reçue' : 'Nouvelle demande de devis' ?></h1>
<p style="margin:0;<?= $body ?>font-size:15px;line-height:23px;"><?php if ($forCustomer): ?>Bonjour <strong><?= esc($customer['first_name']) ?></strong>, merci pour votre demande. Notre équipe l'étudie et vous enverra un devis. En voici le récapitulatif : <?php else: ?><strong><?= esc($customerName) ?></strong> demande un prix pour <?php endif ?><?= esc($plural(count($items), 'produit', 'produits')) ?>, soit <?= esc($plural($units, 'unité', 'unités')) ?>.</p>
<p style="margin:4px 0 20px;<?= $muted ?>">Reçue le <?= esc($submittedAt) ?>, heure de Kinshasa</p>
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td bgcolor="#f26a38" style="background:#f26a38;border-radius:8px;">
<a href="<?= esc($url) ?>" style="display:inline-block;padding:13px 26px;<?= $font ?>font-size:15px;line-height:20px;font-weight:700;color:#172033;text-decoration:none;"><?= $forCustomer ? 'Suivre ma demande' : 'Ouvrir la demande' ?></a>
</td></tr></table>
</td></tr>

<?php if ($title !== null || $message !== null): ?>
<tr><td style="padding-top:16px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?= $card ?>"><tr><td class="pad" style="padding:22px 32px;">
<h2 style="margin:0 0 8px;<?= $head ?>"><?= $forCustomer ? 'Votre message' : 'Message du client' ?></h2>
<?php if ($title !== null): ?><p style="margin:0 0 4px;<?= $body ?>font-weight:700;"><?= esc($title) ?></p><?php endif ?>
<?php if ($message !== null): ?><p style="margin:0;<?= $body ?>word-break:break-word;"><?= nl2br(esc($message)) ?></p><?php endif ?>
</td></tr></table></td></tr>
<?php endif ?>

<tr><td class="pad" style="padding:28px 32px 0;"><h2 style="margin:0;<?= $head ?>">Produits demandés</h2></td></tr>

<?php foreach (array_slice($items, 0, $detailed) as $item): ?>
<?php ['product' => $product, 'variant' => $variant] = $item ?>
<tr><td style="padding-top:12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?= $card ?>"><tr><td class="pad" style="padding:20px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td class="pic" width="96" valign="top" style="width:96px;"><?php if ($item['image'] !== null): ?><img src="<?= str_starts_with($item['image'], 'cid:') ? $item['image'] : esc($item['image']) ?>" width="96" height="96" alt="" style="display:block;border:1px solid #e5eaf1;border-radius:8px;object-fit:contain;"><?php else: ?><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" height="72" style="height:72px;background:#ecf0ff;border-radius:8px;<?= $muted ?>font-size:12px;">Sans photo</td></tr></table><?php endif ?></td>
<td valign="top" style="padding-left:16px;">
<p style="margin:0;<?= $body ?>font-size:15px;font-weight:700;word-break:break-word;"><?php if ($item['product_url'] !== null): ?><a href="<?= esc($item['product_url']) ?>" style="color:#142d50;text-decoration:none;"><?= esc($item['product_name']) ?></a><?php else: ?><?= esc($item['product_name']) ?><?php endif ?></p>
<?php if (($product['short_description'] ?? null) !== null): ?><p style="margin:4px 0 0;<?= $muted ?>"><?= esc(mb_strimwidth($product['short_description'], 0, 180, '…')) ?></p><?php endif ?>
<p style="margin:10px 0 0;<?= $body ?>"><span style="display:inline-block;background:#ffede8;color:#832700;font-weight:700;border-radius:6px;padding:3px 10px;">Quantité : <?= esc($count($item['quantity'])) ?></span></p>
</td>
</tr></table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:14px;border-top:1px solid #e5eaf1;"><tr><td style="padding-top:10px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<?php
$rows = [];

if ($item['unit_price'] !== null) {
    $rows[] = ['Prix indicatif', esc($money($item['unit_price'], $item['currency'])) . " l'unité"];
    $rows[] = ['Total indicatif', '<strong>' . esc($money($item['line_total'], $item['currency'])) . '</strong>'];
} else {
    $rows[] = ['Prix', 'À établir'];
}

foreach ($item['specifications'] ?? [] as $name => $wanted) {
    $rows[] = [(string) $name, '<strong>' . esc($value($wanted)) . '</strong>'];
}

if ($variant !== null) {
    $rows[] = ['Variante', esc($variant['name'])];

    foreach ($variant['attributes'] ?? [] as $name => $attribute) {
        $rows[] = [(string) $name, esc($value($attribute))];
    }

    $rows[] = ['Quantité minimale', esc($count($variant['minimum_order_quantity']))];

    if ($variant['price_tiers'] !== []) {
        $rows[] = ['Prix dégressifs', implode('<br>', array_map(static fn (array $tier): string => esc('Dès ' . $count($tier['min_quantity']) . ' : ' . $money($tier['unit_price'], $item['currency'])), $variant['price_tiers']))];
    }
}

if ($item['weight'] !== null) {
    $rows[] = ['Poids', esc($weight($variant['weight_kg']) . " l'unité, " . $weight($item['weight']) . ' au total')];
}

if ($product !== null) {
    $rows[] = ['Référence', esc($variant['sku'] ?? $product['sku'] ?? '')];
    $rows[] = ['Marque', esc($product['brand'] ?? '')];
    $rows[] = ['Catégorie', esc($product['category']['name'] ?? '')];

    $attributes = [];

    foreach ($product['attributes'] as $attribute) {
        $attributes[$attribute['name']][] = $attribute['value'];
    }

    foreach ($attributes as $name => $values) {
        $rows[] = [(string) $name, esc(implode(', ', $values))];
    }
}

if ($item['reference_url'] !== null) {
    $rows[] = [$forCustomer ? 'Votre lien' : 'Lien du client', '<a href="' . esc($item['reference_url']) . '" style="color:#aa3703;">' . esc(mb_strimwidth($item['reference_url'], 0, 70, '…')) . '</a>'];
}

foreach ($rows as [$label, $content]) {
    echo $content === '' ? '' : $fact($label, $content) . "\n";
}
?>
</table></td></tr></table>
<?php if ($item['note'] !== null): ?><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px;"><tr><td style="background:#ffefd7;border-radius:8px;padding:11px 14px;<?= $body ?>font-size:13px;line-height:20px;word-break:break-word;"><strong>Remarque :</strong> <?= nl2br(esc($item['note'])) ?></td></tr></table><?php endif ?>
</td></tr></table></td></tr>
<?php endforeach ?>

<?php if (count($items) > $detailed): ?>
<tr><td style="padding-top:12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?= $card ?>"><tr><td class="pad" style="padding:20px 32px;">
<p style="margin:0 0 6px;<?= $body ?>font-weight:700;">Autres produits (fiches complètes dans la demande)</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<?php foreach (array_slice($items, $detailed) as $item): ?><tr><td style="<?= $body ?>font-size:13px;padding:3px 10px 3px 0;"><?= esc($item['product_name']) ?></td><td align="right" valign="top" style="<?= $body ?>font-size:13px;padding:3px 0;white-space:nowrap;">× <?= esc($count($item['quantity'])) ?></td></tr>
<?php endforeach ?>
</table></td></tr></table></td></tr>
<?php endif ?>

<?php if ($total !== null): ?>
<tr><td style="padding-top:12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#142d50;border-radius:12px;"><tr>
<td class="pad" style="padding:18px 32px;<?= $font ?>font-size:14px;line-height:20px;color:#ffffff;"><strong>Total indicatif</strong><br><span style="font-size:12px;color:#c9d5ea;">Prix du catalogue, hors frais et transport<?= $forCustomer ? '.<br>Votre devis fixera le prix définitif' : '' ?><?= $unpriced > 0 ? '.<br>' . esc($plural($unpriced, 'produit sans prix non compté', 'produits sans prix non comptés')) : '' ?></span></td>
<td class="pad" align="right" style="padding:18px 32px;<?= $font ?>font-size:21px;line-height:28px;font-weight:700;color:#ffffff;white-space:nowrap;"><?= esc($money($total, 'USD')) ?></td>
</tr></table></td></tr>
<?php endif ?>

<tr><td style="padding-top:12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="<?= $card ?>"><tr><td class="pad" style="padding:22px 32px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td class="col" width="50%" valign="top" style="padding-right:14px;<?= $body ?>">
<h2 style="margin:0 0 6px;<?= $head ?>"><?= $forCustomer ? 'Vos coordonnées' : 'Client' ?></h2>
<strong><?= esc($customerName) ?></strong><br>
<?php if ($company['company_name'] !== null): ?><?= esc($company['company_name']) ?><br><?php endif ?>
<?php if ($company['rccm_number'] !== null): ?>RCCM : <?= esc($company['rccm_number']) ?><br><?php endif ?>
<a href="tel:<?= esc($customer['phone']) ?>" style="color:#aa3703;"><?= esc($customer['phone']) ?></a><?= $forCustomer || $customer['phone_verified'] ? '' : ' (non vérifié)' ?><br>
<?php if ($customer['email'] !== null): ?><a href="mailto:<?= esc($customer['email']) ?>" style="color:#aa3703;word-break:break-all;"><?= esc($customer['email']) ?></a><br><?php endif ?>
Devise souhaitée : <?= esc($currency) ?>
</td>
<td class="col gap" width="50%" valign="top" style="padding-left:14px;<?= $body ?>">
<h2 style="margin:0 0 6px;<?= $head ?>">Livraison</h2>
<?php if ($address === null): ?><span style="color:#5b6577;">Adresse non précisée</span><?php else: ?>
<strong><?= esc($address['recipient_name']) ?></strong><br>
<?= esc($address['recipient_phone']) ?><br>
<?= esc(implode(', ', array_filter([$address['address_line1'], $address['address_line2']]))) ?><br>
<?php if ((string) $address['landmark'] !== ''): ?>Repère : <?= esc($address['landmark']) ?><br><?php endif ?>
<?= esc(implode(', ', array_unique(array_filter([$address['city'], $address['province'], $address['country']])))) ?>
<?php endif ?>
</td>
</tr></table>
<?php if ($files !== []): ?><p style="margin:18px 0 0;padding-top:14px;border-top:1px solid #e5eaf1;<?= $body ?>"><strong>Fichiers joints, à consulter dans la demande :</strong> <?= esc(implode(', ', $files)) ?></p><?php endif ?>
</td></tr></table></td></tr>

<tr><td align="center" class="pad" style="padding:24px 32px 8px;<?= $muted ?>font-size:12px;line-height:18px;">
<strong style="color:#142d50;">Chine Express RDC</strong><br><?= $forCustomer ? 'Vous recevez cet e-mail car vous avez demandé un devis.' : 'Vous recevez cet e-mail car vous traitez les demandes de devis.' ?>
</td></tr>
</table>
</td></tr></table>
</body>
</html>
