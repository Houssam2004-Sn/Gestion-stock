<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
$a=item(positive_id($_GET['id']??0));
if(!$a || $a['date_sortie']===null){ flash('Aucun bon de sortie disponible pour cet article.',true); go('articles.php'); }
$ref='BS-'.substr($a['date_sortie'],0,4).'-'.str_pad((string)$a['id'],4,'0',STR_PAD_LEFT);
$title='Bon de sortie'; $active='articles'; require __DIR__.'/header.php';
?>
<div class="receipt-toolbar no-print"><a class="btn btn-white" href="<?= h(url('articles.php')) ?>"><i class="bi bi-arrow-left"></i>Retour à la liste</a><button class="btn btn-main" type="button" data-print><i class="bi bi-printer"></i>Imprimer</button></div>
<article class="receipt"><header class="receipt-top"><div class="rowflex"><?= $logo ?><div><strong>Gestock</strong><p>Magasin des fournitures</p></div></div><div class="right"><div class="eyebrow">Document de sortie</div><h2>Bon de sortie</h2><small><?= h($ref) ?></small></div></header>
<div class="form-grid"><div><h3>Bénéficiaire</h3><p><?= h($a['beneficiaire']) ?></p></div><div><h3>Date de sortie</h3><p><?= h(frdate($a['date_sortie'])) ?></p></div></div>
<table><thead><tr><th>Numéro d’article</th><th>Désignation</th><th>Quantité</th></tr></thead><tbody><tr><td><?= h($a['numero_article']) ?></td><td><?= h($a['designation']) ?></td><td><?= h(fmt($a['quantite'])) ?></td></tr></tbody></table>
<h3>Observation</h3><p><?= h($a['observation']?:'Aucune observation.') ?></p><div class="signature-grid"><div>Magasinier<small>Nom, date et signature</small></div><div>Bénéficiaire<small>Nom, date et signature</small></div></div><p class="small muted"><?= h($ref) ?> · Sortie totale · Édité le <?= h(frdate(date('Y-m-d'))) ?></p></article>
<?php require __DIR__.'/footer.php'; ?>
