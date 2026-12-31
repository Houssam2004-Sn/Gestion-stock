<?php
declare(strict_types=1);
define('GESTOCK_CONTROLE_PASSIF',($_GET['session']??'')==='verifier');
require_once __DIR__.'/auth.php';
allow('GET');
[$stats,$groups,$recent,$months]=transaction(static function(){
    $stats=sql('SELECT COUNT(*) AS total,COALESCE(SUM(a.quantite>COALESCE(t.livre,0)),0) AS disponible,COALESCE(SUM(a.quantite-COALESCE(t.livre,0)),0) AS unites'.stock_from())->fetch();
    $groups=['Bon'=>0,'Marché'=>0,'Autre'=>0];foreach(sql('SELECT '.group_sql().' AS categorie,COUNT(*) AS n FROM articles a GROUP BY categorie') as $r)$groups[$r['categorie']]=(int)$r['n'];
    $recent=sql(stock_select().' ORDER BY a.date_entree DESC,a.id DESC LIMIT 5')->fetchAll();
    $first=(new DateTimeImmutable('first day of this month'))->modify('-11 months');$months=[];
    for($i=0;$i<12;$i++){$key=$first->modify('+'.$i.' months')->format('Y-m');$months[$key]=['month'=>$key,'in'=>0,'out'=>0];}
    foreach([['articles','date_entree','in'],['sorties','date_sortie','out']] as [$table,$date,$key])foreach(sql("SELECT DATE_FORMAT($date,'%Y-%m') AS mois,COUNT(*) AS n FROM $table WHERE $date BETWEEN ? AND ? GROUP BY mois",[$first->format('Y-m-d'),date('Y-m-d')]) as $r)if(isset($months[$r['mois']]))$months[$r['mois']][$key]=(int)$r['n'];
    return [$stats,$groups,$recent,array_values($months)];
});
$title='Tableau de bord';$active='home';require __DIR__.'/header.php';
intro($title,'Retrouvez une vue d’ensemble de votre stock de fournitures.','Espace de gestion',button('article_form.php','Ajouter un article','plus-lg','btn-main'));
if(!(int)$stats['total']): ?>
<section class="welcome-band"><div class="welcome-copy"><div class="overline">Premiers pas</div><h2>Bienvenue dans votre inventaire</h2><p>Enregistrez votre première fourniture pour commencer le suivi du stock.</p></div><div class="welcome-art"><img src="<?=h(url('assets/img/entrepot.svg'))?>" alt=""></div></section>
<?php endif; ?>
<div class="stats"><?php foreach([['Total des articles',$stats['total'],'box-seam','blue',''],['En stock',$stats['disponible'],'box-arrow-in-down','mint','stock'],['Épuisés',(int)$stats['total']-(int)$stats['disponible'],'box-arrow-up-right','peach','epuise'],['Quantité en stock',$stats['unites'],'layers','purple','stock']] as [$label,$n,$icon,$tone,$filter]): ?><a href="<?=h(url('articles.php?statut='.$filter))?>" class="stat entry-in tone-<?=h($tone)?>"><div class="stat-top"><span class="icon-tile"><i class="bi bi-<?=h($icon)?>"></i></span><?=h($label)?></div><div class="stat-bottom"><strong class="stat-value"><?=h(fmt($n))?></strong></div><p class="stat-note"><?=$label==='Quantité en stock'?'Unités restantes':'Références enregistrées'?></p></a><?php endforeach; ?></div>
<div class="dashboard-grid"><section class="panel"><div class="panel-head"><div><h2>Mouvements de stock</h2><p>Nombre d’entrées et de sorties partielles</p></div><select class="period-select" data-period aria-label="Période"><option value="3">3 derniers mois</option><option value="6" selected>6 derniers mois</option><option value="12">12 derniers mois</option></select></div><div class="chart-area" data-movements="<?=h(json_encode($months,JSON_THROW_ON_ERROR))?>"></div></section><section class="panel"><div class="panel-head"><div><h2>Modes d’acquisition</h2><p>Répartition par préfixe du libellé</p></div></div><div class="donut-content" data-acquisition="<?=h(json_encode(array_values($groups)))?>"></div><noscript><div class="panel-pad"><?php foreach($groups as $g=>$n): ?><p><?=h($g)?> : <?=h($n)?></p><?php endforeach; ?></div></noscript></section></div>
<section class="panel table-panel">
  <div class="panel-head"><div><h2>Dernières entrées</h2><p>Les cinq dernières fournitures enregistrées</p></div><?=button('articles.php','Voir les articles','arrow-right','btn-white btn-slim')?></div>
  <div class="table-scroll"><table class="stock-table"><thead><tr><th>Article</th><th>Initiale</th><th>Sorti</th><th>Reste</th><th>Entrée</th><th>Statut</th></tr></thead><tbody>
  <?php foreach($recent as $a): ?>
    <tr><td><a class="item-name" href="<?=h(url('article_view.php?id='.(int)$a['id']))?>"><?=h($a['designation'])?></a><small class="item-ref"><?=h($a['numero_article'])?></small></td>
    <td><?=h(fmt($a['quantite']))?></td><td><?=h(fmt($a['sorti']))?></td><td class="qty"><?=h(fmt($a['reste']))?></td><td><?=h(frdate($a['date_entree']))?></td><td><?=badge((int)$a['reste'])?></td></tr>
  <?php endforeach; if(!$recent): ?><tr><td colspan="6" class="empty-state">Aucun article pour le moment</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php require __DIR__.'/footer.php'; ?>