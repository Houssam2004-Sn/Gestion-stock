<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin();
$labels=['ajout'=>'Ajout','modification'=>'Modification','suppression'=>'Suppression','sortie'=>'Sortie'];
$action=value($_GET,'action'); if(!isset($labels[$action]))$action='';
$where=$action?' WHERE j.action=?':''; $args=$action?[$action]:[];
$total=(int)sql('SELECT COUNT(*) FROM journal j'.$where,$args)->fetchColumn();
$page=max(1,min(positive_id($_GET['page']??1),max(1,(int)ceil($total/20))));
$log=sql('SELECT j.* FROM journal j'.$where.' ORDER BY j.created_at DESC,j.id DESC LIMIT 20 OFFSET '.(int)(($page-1)*20),$args)->fetchAll();
$title='Journal d’activité'; $active='journal'; require dirname(__DIR__).'/header.php';
intro($title,'Consultez l’historique des opérations effectuées sur votre inventaire.','Administration');
?>
<section class="panel table-panel"><div class="panel-head"><h2>Historique des opérations</h2><form method="get" class="rowflex"><select class="period-select" name="action" aria-label="Type d’opération"><option value="">Toutes les actions</option><?php foreach($labels as $k=>$v): ?><option value="<?= h($k) ?>" <?= $action===$k?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="btn btn-white btn-slim" type="submit">Filtrer</button></form></div><div class="table-scroll"><table class="stock-table"><thead><tr><th>Date et heure</th><th>Action</th><th>Article</th><th>Détails</th></tr></thead><tbody>
<?php foreach($log as $j): ?><tr><td class="nowrap"><?= h(frdate($j['created_at']).' à '.substr($j['created_at'],11,5)) ?></td><td><span class="tag"><?= h($labels[$j['action']]??'Opération') ?></span></td><td>#<?= h($j['article_id']) ?></td><td class="wrap"><?= h($j['details']) ?></td></tr><?php endforeach; ?>
<?php if(!$log): ?><tr><td colspan="4" class="empty-state">Aucune activité pour cette sélection.</td></tr><?php endif; ?>
</tbody></table></div><?php pagination($total,$page,'admin/journal.php',['action'=>$action]); ?></section>
<?php require dirname(__DIR__).'/footer.php'; ?>
