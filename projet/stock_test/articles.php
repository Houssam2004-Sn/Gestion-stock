<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('GET');
[$where,$params,$f,$err]=filters($_GET);
$count=(int)sql('SELECT COUNT(*)'.stock_from().$where,$params)->fetchColumn();$page=page_number($count);
$rows=sql(stock_select().$where.' ORDER BY a.date_entree DESC,a.id DESC LIMIT 20 OFFSET '.(int)(($page-1)*20),$params)->fetchAll();
$empty=$count===0&&!(bool)sql('SELECT EXISTS(SELECT 1 FROM articles LIMIT 1)')->fetchColumn();
$title='Articles';$active='list';require __DIR__.'/header.php';
$buttons=admin()?button('export.php?'.http_build_query($f),'Exporter en CSV','download'):'';
intro($title,'Consultez les quantités initiales, les sorties et le stock restant.','Inventaire',$buttons.(!$empty?button('article_form.php','Ajouter un article','plus-lg','btn-main'):''));
?>
<?php if($empty): ?><section class="panel empty-list-panel"><div class="inventory-empty"><span class="empty-stock-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span><h3>Aucun article pour le moment</h3><p>Ajoutez votre première fourniture pour commencer.</p><?=button('article_form.php','Ajouter un article','plus-lg','btn-main')?></div></section>
<?php else: ?><section class="panel panel-pad section-gap"><form method="get"><div class="filter-grid"><?php field('Rechercher','q',$f['q'],'search','maxlength="255" placeholder="Article, acquisition, fournisseur, bénéficiaire…"'); ?><label class="field"><span>Statut</span><select class="control" name="statut"><?php foreach([''=>'Tous les statuts','stock'=>'En stock','epuise'=>'Épuisé'] as $k=>$v): ?><option value="<?=h($k)?>" <?=$f['statut']===$k?'selected':''?>><?=h($v)?></option><?php endforeach; ?></select></label><?php field('Mode d’acquisition','mode',$f['mode'],'search','maxlength="150" placeholder="Rechercher un libellé"'); ?></div><div class="filter-dates"><?php field('Entrée du','du',$f['du'],'date');field('Au','au',$f['au'],'date'); ?><label class="field"><span>Catégorie</span><select class="control" name="groupe"><?php foreach(['','Bon','Marché','Autre'] as $g): ?><option value="<?=h($g)?>" <?=$f['groupe']===$g?'selected':''?>><?=h($g?:'Toutes')?></option><?php endforeach; ?></select></label><span class="spacer"></span><?=button('articles.php','Réinitialiser','arrow-counterclockwise')?><button class="btn btn-main" type="submit">Filtrer</button></div></form></section>
<?php errors($err); ?><section class="panel table-panel"><div class="panel-head"><h2>Liste des articles <span class="count-box"><?=h(fmt($count))?></span></h2><small class="muted">20 par page</small></div><div class="table-scroll"><table class="stock-table list-table"><thead><tr><th>Article</th><th>Initiale</th><th>Sorti</th><th>Reste</th><th>Entrée</th><th>Acquisition</th><th>Statut</th><th class="right">Actions</th></tr></thead><tbody>
<?php foreach($rows as $a):$id=(int)$a['id']; ?>
<tr><td><a class="item-name" href="<?=h(url('article_view.php?id='.$id))?>"><?=h($a['designation'])?></a><small class="item-ref"><?=h($a['numero_article'])?> · <?=h($a['fournisseur']??'Non renseigné')?></small></td>
<td><?=h(fmt($a['quantite']))?></td><td><?=h(fmt($a['sorti']))?></td><td class="qty"><?=h(fmt($a['reste']))?></td><td class="nowrap"><?=h(frdate($a['date_entree']))?></td><td><?=h($a['mode_acquisition'])?></td><td><?=badge((int)$a['reste'])?></td>
<td><div class="list-actions"><a class="icon-btn" href="<?=h(url('article_view.php?id='.$id))?>" title="Fiche et historique" aria-label="Fiche et historique"><i class="bi bi-eye"></i></a>
<?php if((int)$a['reste']>0): ?><a class="icon-btn" href="<?=h(url('sortie.php?article_id='.$id))?>" title="Enregistrer une sortie" aria-label="Enregistrer une sortie"><i class="bi bi-box-arrow-up-right"></i></a><?php endif; ?>
<?php if(admin()): ?><a class="icon-btn" href="<?=h(url('article_form.php?id='.$id))?>" title="Modifier" aria-label="Modifier l’article"><i class="bi bi-pencil"></i></a><?php remove_button('article',$id,stamp($a),$a['numero_article'].' · '.$a['designation']);endif; ?>
</div></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="8" class="empty-state">Aucun article ne correspond aux filtres.</td></tr><?php endif; ?></tbody></table></div><?php pagination($count,$page,'articles.php',$f); ?></section><?php endif; ?>
<?php require __DIR__.'/footer.php'; ?>