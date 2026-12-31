<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('GET');$id=ident($_GET);
$s=sql('SELECT s.*,a.numero_article,a.designation,a.quantite AS initiale,a.mode_acquisition,a.fournisseur,a.date_entree,u.nom_utilisateur AS auteur,
    (SELECT COALESCE(SUM(x.quantite),0) FROM sorties x WHERE x.article_id=s.article_id AND x.id<s.id) AS avant,
    (SELECT SUM(x.quantite) FROM sorties x WHERE x.article_id=s.article_id) AS total_actuel
    FROM sorties s JOIN articles a ON a.id=s.article_id LEFT JOIN utilisateurs u ON u.id=s.utilisateur_id WHERE s.id=?',[$id])->fetch();
if(!$s){flash('Bon de sortie introuvable.',true);go('articles.php');}
$cumul=(int)$s['avant']+(int)$s['quantite'];$reste=(int)$s['initiale']-$cumul;
$resteActuel=(int)$s['initiale']-(int)$s['total_actuel'];
$title='Bon de sortie';$active='list';require __DIR__.'/header.php';
?>
<div class="receipt-toolbar no-print"><?=button('article_view.php?id='.(int)$s['article_id'],'Fiche article','arrow-left')?><button type="button" class="btn btn-main" data-print><i class="bi bi-printer"></i>Imprimer</button></div>
<article class="receipt"><header class="receipt-top"><div class="rowflex"><?=$brand?><div><strong>Gestock</strong><p>Magasin des fournitures</p></div></div><div class="right"><div class="eyebrow">Document de délivrance</div><h2>Bon de sortie</h2><small><?=h(receipt_ref($s))?></small></div></header><div class="form-grid"><div><h3>Bénéficiaire</h3><p><?=h($s['beneficiaire'])?></p></div><div><h3>Date de sortie</h3><p><?=h(frdate($s['date_sortie']))?></p></div><div><h3>Acquisition</h3><p><?=h($s['mode_acquisition'])?></p></div><div><h3>Enregistré par</h3><p><?=h($s['auteur']??'Non renseigné')?></p></div></div>
<table><thead><tr><th>Numéro d’article</th><th>Désignation</th><th>Quantité sortie</th></tr></thead><tbody><tr><td><?=h($s['numero_article'])?></td><td><?=h($s['designation'])?></td><td><strong><?=h(fmt($s['quantite']))?></strong></td></tr></tbody></table>
<h3>Situation après ce bon</h3><dl class="kv"><div><dt>Quantité initiale</dt><dd><?=h(fmt($s['initiale']))?></dd></div><div><dt>Total déjà sorti avant ce bon</dt><dd><?=h(fmt($s['avant']))?></dd></div><div><dt>Total sorti, ce bon inclus</dt><dd><?=h(fmt($cumul))?></dd></div><div class="receipt-balance"><dt>RESTE EN STOCK</dt><dd><?=h(fmt($reste))?> unités</dd></div></dl><p class="form-help">Cumul dans l’ordre d’enregistrement des bons, corrections incluses. Les sorties postérieures à ce bon sont exclues.</p>
<?php if($resteActuel!==$reste): ?><p class="form-help">Stock actuel à la réimpression : <?=h(fmt($resteActuel))?> unités.</p><?php endif; ?>
<h3>Observation</h3><p><?=h($s['observation']??'Aucune observation.')?></p><div class="signature-grid"><div>Magasinier<small>Nom, date et signature</small></div><div>Bénéficiaire<small>Nom, date et signature</small></div></div><p class="muted small"><?=h(receipt_ref($s))?> · Édité le <?=h(frdate(date('Y-m-d')))?></p></article>
<?php require __DIR__.'/footer.php'; ?>