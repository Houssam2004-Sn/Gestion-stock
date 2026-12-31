<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin();allow('GET');
$labels=['ajout'=>'Ajout','modification'=>'Modification','suppression'=>'Suppression','sortie'=>'Sortie'];
$action=val($_GET,'action');if(!isset($labels[$action]))$action='';$where=$action!==''?' WHERE action=?':'';$params=$action!==''?[$action]:[];
$count=(int)sql('SELECT COUNT(*) FROM journal'.$where,$params)->fetchColumn();$page=page_number($count);
$rows=sql('SELECT id,action,acteur,article_id,sortie_id,details,created_at FROM journal'.$where.' ORDER BY created_at DESC,id DESC LIMIT 20 OFFSET '.(int)(($page-1)*20),$params)->fetchAll();
$title='Journal d’activité';$active='log';require dirname(__DIR__).'/header.php';
intro($title,'Consultez les opérations et leur auteur, sans modifier l’historique.','Administration');
?>
<section class="panel table-panel"><div class="panel-head"><h2>Historique <span class="count-box"><?=h(fmt($count))?></span></h2><form method="get" class="rowflex"><select class="period-select" name="action" aria-label="Nature de l’opération"><option value="">Toutes les opérations</option><?php foreach($labels as $k=>$v): ?><option value="<?=h($k)?>" <?=$action===$k?'selected':''?>><?=h($v)?></option><?php endforeach; ?></select><button class="btn btn-white btn-slim" type="submit">Filtrer</button></form></div><div class="table-scroll"><table class="stock-table"><thead><tr><th>Date et heure</th><th>Utilisateur</th><th>Action</th><th>Article</th><th>Sortie</th><th>Détails</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td class="nowrap"><?=h(frdate($r['created_at']).' à '.substr($r['created_at'],11,5))?></td><td><?=h($r['acteur']??'Historique antérieur')?></td><td><span class="tag"><?=h($labels[$r['action']])?></span></td><td><?=h($r['article_id']??'Non concerné')?></td><td><?=h($r['sortie_id']??'Non concerné')?></td><td class="wrap"><?=h($r['details'])?></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="6" class="empty-state">Aucune activité pour le moment.</td></tr><?php endif; ?></tbody></table></div><?php pagination($count,$page,'admin/journal.php',['action'=>$action]); ?></section>
<?php require dirname(__DIR__).'/footer.php'; ?>