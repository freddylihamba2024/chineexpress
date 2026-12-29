<?php
/**
 * Devis, facture et reçu. Variables : voir DocumentService.
 * dompdf ne connaît ni flex ni grid : la mise en page est en tableaux.
 */
$rows = static fn (array $values): array => array_filter($values, static fn (?string $value): bool => $value !== null && $value !== '');
$name = $legal['name'] ?: 'Chine Express RDC';
$ids  = $rows(['RCCM' => $legal['rccm'], 'Id. Nat.' => $legal['national_id'], 'N° impôt' => $legal['tax_number']]);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?= esc("{$title} {$number}") ?></title>
<style>
@page { margin: 34px 0 74px; }
@page :first { margin-top: 0; }
* { box-sizing: border-box; }
body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 1.45; color: #172033; }
table { width: 100%; border-collapse: collapse; }
td, th { padding: 0; vertical-align: top; text-align: left; font-weight: normal; }
.right { text-align: right; }
.nowrap { white-space: nowrap; }
.muted { color: #5b6577; }
.head { background: #142d50; color: #fff; border-bottom: 4px solid #f26a38; }
.head td { padding: 22px 40px; vertical-align: middle; }
.head .kind { font-size: 18pt; font-weight: bold; line-height: 1.2; }
.head .number { font-size: 10pt; color: #c9d5ea; }
.page { padding: 26px 40px 0; }
h2 { margin: 0 0 5px; font-size: 8pt; font-weight: bold; color: #142d50; }
.parties td { width: 34%; padding-right: 18px; word-wrap: break-word; }
.facts td { width: auto; padding: 0 0 2px; }
.facts td + td { text-align: right; font-weight: bold; }
.stamp { display: inline-block; margin-bottom: 8px; padding: 3px 10px; border-radius: 9px; font-size: 8pt; font-weight: bold; }
.good { background: #dff3e6; color: #14532d; }
.wait { background: #ffefd7; color: #7a4100; }
.bad { background: #fbe3e1; color: #8c1d18; }
/* Largeurs fixes : un mot très long ne pousse pas les prix hors de la page. */
.parties, .items { table-layout: fixed; }
.items { margin-top: 26px; }
.items th { background: #eef2f8; color: #142d50; font-size: 8pt; font-weight: bold; padding: 7px 9px; }
.items td { padding: 9px; border-bottom: 1px solid #e5eaf1; }
.items tr { page-break-inside: avoid; }
.items td:first-child { word-wrap: break-word; }
.items .right { text-align: right; white-space: nowrap; }
.sums { margin-top: 16px; page-break-inside: avoid; }
.box { background: #f3f5f8; border-radius: 6px; padding: 12px 14px; }
.lines td { padding: 3px 0; }
.lines td + td { text-align: right; white-space: nowrap; }
.total td { padding: 9px 0; border-top: 2px solid #142d50; font-size: 12pt; font-weight: bold; color: #142d50; }
.note { margin-top: 18px; word-wrap: break-word; }
.received { margin-top: 26px; background: #f3f5f8; border-left: 4px solid #f26a38; padding: 16px 20px; }
.received strong { display: block; font-size: 21pt; line-height: 1.25; color: #142d50; }
.detail { margin-top: 16px; }
.detail td { padding: 8px 0; border-bottom: 1px solid #e5eaf1; }
.detail td + td { text-align: right; font-weight: bold; }
.foot { position: fixed; left: 40px; right: 40px; bottom: -58px; height: 44px; padding: 7px 60px 0 0; border-top: 1px solid #d5dce7; font-size: 7pt; line-height: 1.5; color: #5b6577; }
</style>
</head>
<body>
<div class="foot"><strong><?= esc($name) ?></strong><?= esc(implode('', array_map(static fn (string $text): string => " · {$text}", $rows([$contact['address'], $contact['phone'], $contact['email']])))) ?>
<?php if ($ids !== []): ?><br><?= esc(implode(' · ', array_map(static fn (string $label, string $value): string => "{$label} : {$value}", array_keys($ids), $ids))) ?><?php endif ?></div>

<table class="head"><tr>
<td><img src="<?= $logo ?>" width="80" height="76" alt=""></td>
<td class="right"><div class="kind"><?= esc($title) ?></div><div class="number"><?= esc($number) ?></div></td>
</tr></table>

<div class="page">
<table class="parties"><tr>
<td><h2>Client</h2><?php foreach (array_values($customer) as $index => $line): ?><?= $index === 0 ? '<strong>' . esc($line) . '</strong>' : '<br>' . esc($line) ?><?php endforeach ?></td>
<td><?php if ($delivery !== []): ?><h2>Livraison</h2><?= implode('<br>', array_map(esc(...), $delivery)) ?><?php endif ?></td>
<td style="padding-right:0">
<?php if ($stamp !== null): ?><div class="right"><span class="stamp <?= $stamp[1] ?>"><?= esc($stamp[0]) ?></span></div><?php endif ?>
<table class="facts"><?php foreach ($rows($facts) as $label => $value): ?><tr><td class="muted"><?= esc($label) ?></td><td><?= esc($value) ?></td></tr><?php endforeach ?></table>
</td>
</tr></table>

<?php if ($amount !== null): ?>
<div class="received"><span class="muted">Montant reçu</span><strong><?= esc($amount) ?></strong></div>
<table class="detail"><?php foreach ($rows($detail) as $label => $value): ?><tr><td class="muted"><?= esc($label) ?></td><td><?= esc($value) ?></td></tr><?php endforeach ?></table>
<?php endif ?>

<?php if ($items !== []): ?>
<table class="items">
<thead><tr><th style="width:46%">Article</th><th class="right" style="width:13%">Quantité</th><th class="right" style="width:19%">Prix par pièce</th><th class="right" style="width:22%">Montant</th></tr></thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr><td><?= esc($item['name']) ?></td><td class="right"><?= esc($item['quantity']) ?></td><td class="right"><?= esc($item['price']) ?></td><td class="right"><?= esc($item['total']) ?></td></tr>
<?php endforeach ?>
</tbody>
</table>

<table class="sums"><tr>
<td style="width:48%">
<?php foreach ($aside as $heading => $lines): ?>
<div class="box"><h2><?= esc($heading) ?></h2>
<table class="lines"><?php foreach ($lines as $label => $value): ?><tr><td><?= esc($label) ?></td><td><?= esc($value) ?></td></tr><?php endforeach ?></table>
<?php if ($asideNote !== null): ?><div class="muted" style="font-size:7.5pt"><?= esc($asideNote) ?></div><?php endif ?></div>
<?php endforeach ?>
</td>
<td style="width:6%"></td>
<td>
<table class="lines">
<?php foreach ($totals as $label => $value): ?><tr><td><?= esc($label) ?></td><td><?= esc($value) ?></td></tr><?php endforeach ?>
<tr class="total"><td><?= esc($total[0]) ?></td><td><?= esc($total[1]) ?></td></tr>
<?php foreach ($after as $label => $value): ?><tr><td><?= esc($label) ?></td><td><strong><?= esc($value) ?></strong></td></tr><?php endforeach ?>
</table>
</td>
</tr></table>
<?php endif ?>

<?php if ($accounts !== []): ?>
<div class="note"><h2>Où payer</h2><?php foreach ($accounts as $account): ?><div style="margin-bottom:5px"><strong><?= esc($account['label']) ?></strong> : <?= nl2br(esc($account['details'])) ?></div><?php endforeach ?></div>
<?php endif ?>
<?php foreach ($rows($notes) as $heading => $text): ?>
<div class="note"><h2><?= esc($heading) ?></h2><?= nl2br(esc($text)) ?></div>
<?php endforeach ?>
</div>
</body>
</html>
