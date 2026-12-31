<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
[$where,$args,$f,$errors]=article_filters($_GET);
$total=(int)sql('SELECT COUNT(*) FROM articles'.$where,$args)->fetchColumn();
$inventoryEmpty=$total===0 && !(bool)sql('SELECT EXISTS(SELECT 1 FROM articles LIMIT 1)')->fetchColumn();
$page=max(1,min(positive_id($_GET['page']??1),max(1,(int)ceil($total/20)))); $offset=($page-1)*20;
$list=sql('SELECT * FROM articles'.$where.' ORDER BY date_entree DESC,id DESC LIMIT 20 OFFSET '.(int)$offset,$args)->fetchAll();
$title='Articles'; $active='articles'; require __DIR__.'/header.php';
$actions=is_admin()?'<a class="btn btn-white" href="'.h(url('export.php?'.http_build_query($f))).'"><i class="bi bi-download"></i>Exporter en CSV</a>':'';
intro('Articles','Recherchez et filtrez les fournitures de votre inventaire.','Inventaire',$actions.($inventoryEmpty?'':add_button()));
if ($inventoryEmpty) {
    echo '<section class="panel empty-list-panel"><div class="panel-head"><div class="table-heading"><h2>Liste des articles</h2><span class="count-box">0</span></div></div>';
    empty_inventory(); echo '</section>';
    require __DIR__.'/footer.php'; return;
}
?>
<section class="panel panel-pad section-gap"><form method="get" action="<?= h(url('articles.php')) ?>"><div class="filter-grid">
<?php input_field('Rechercher un article','q',$f['q'],'search','maxlength="255" placeholder="Numéro, désignation, fournisseur ou bénéficiaire"'); ?>
<label class="field"><span>Statut</span><select class="control" name="statut"><?php foreach([''=>'Tous les statuts','stock'=>'En stock','sorti'=>'Sorti'] as $k=>$l): ?><option value="<?= h($k) ?>" <?= $f['statut']===$k?'selected':'' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
<label class="field"><span>Mode d’acquisition</span><select class="control" name="mode"><option value="">Tous les modes</option><?php foreach(MODES as $m): ?><option value="<?= h($m) ?>" <?= $m===$f['mode']?'selected':'' ?>><?= h($m) ?></option><?php endforeach; ?></select></label></div>
<div class="filter-dates"><?php input_field('Entrée à partir du','du',$f['du'],'date'); input_field('Jusqu’au','au',$f['au'],'date'); ?><span class="spacer"></span><a class="btn btn-white" href="<?= h(url('articles.php')) ?>">Réinitialiser</a><button class="btn btn-main" type="submit"><i class="bi bi-funnel"></i>Appliquer les filtres</button></div></form></section>
<?php errors_html($errors); ?>
<section class="panel table-panel"><div class="panel-head"><div class="table-heading"><h2>Liste des articles</h2><span class="count-box"><?= h(fmt($total)) ?></span></div><span class="small muted">20 par page</span></div><div class="table-scroll"><table class="stock-table list-table"><thead><tr><th>Article</th><th>Quantité</th><th>Entrée</th><th>Fournisseur</th><th>Acquisition</th><th>Statut</th><th class="right">Actions</th></tr></thead><tbody>
<?php foreach($list as $a): $id=(int)$a['id']; ?><tr><td><strong class="item-name"><?= h($a['designation']) ?></strong><small class="item-ref"><?= h($a['numero_article']) ?></small></td><td class="qty"><?= h(fmt($a['quantite'])) ?></td><td class="nowrap"><?= h(frdate($a['date_entree'])) ?></td><td><?= h($a['fournisseur']?:'Non renseigné') ?></td><td><?= h($a['mode_acquisition']) ?></td><td><?= badge($a) ?></td><td><div class="list-actions">
<?php if(is_admin()): ?><a class="icon-btn" title="Modifier l’article" aria-label="Modifier l’article" href="<?= h(url('article_form.php?id='.$id)) ?>"><i class="bi bi-pencil"></i></a><?php endif; ?>
<?php if($a['date_sortie']===null): ?><a class="icon-btn" href="<?= h(url('sortie.php?id='.$id)) ?>" title="Enregistrer la sortie" aria-label="Enregistrer la sortie"><i class="bi bi-box-arrow-up-right"></i></a><?php else: ?><a class="icon-btn" href="<?= h(url('bon_sortie.php?id='.$id)) ?>" title="Bon de sortie" aria-label="Bon de sortie"><i class="bi bi-printer"></i></a><?php endif; ?>
<?php if(is_admin()): ?><a class="icon-btn danger-text" href="<?= h(url('delete.php?id='.$id)) ?>" title="Supprimer l’article" aria-label="Supprimer l’article"><i class="bi bi-trash"></i></a><?php endif; ?>
</div></td></tr><?php endforeach; ?>
<?php if(!$list): ?><tr><td colspan="7" class="empty-state">Aucun article ne correspond à votre recherche.</td></tr><?php endif; ?>
</tbody></table></div><?php pagination($total,$page,'articles.php',$f); ?></section>
<?php require __DIR__.'/footer.php'; ?>
