<?php
declare(strict_types=1);
// Le contrôle automatique d'expiration ne prolonge pas une session inactive.
define('GESTOCK_PASSIVE_CHECK',($_SERVER['REQUEST_METHOD']??'GET')==='GET' && ($_GET['session']??'')==='verifier');
require_once __DIR__.'/auth.php';
$title='Tableau de bord'; $active='dashboard';
if (value($_GET,'format')==='etat') {
    if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') { http_response_code(405); header('Allow: GET'); exit; }
    $items=sql('SELECT * FROM articles ORDER BY date_entree DESC,id DESC')->fetchAll();
    foreach ($items as &$row) $row['version']=fingerprint($row);
    unset($row);
    $etat=['articles'=>$items,'me'=>null,'csrf'=>csrf(),'base'=>url('')];
    if (is_admin()) {
        $etat['me']=['id'=>1,'nom'=>$me['nom_utilisateur']];
        $etat['journal']=sql('SELECT id,action,article_id,details,created_at FROM journal ORDER BY created_at DESC,id DESC')->fetchAll();
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($etat, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}
$stats=sql('SELECT COUNT(*) AS total, COALESCE(SUM(date_sortie IS NULL),0) AS disponible, COALESCE(SUM(CASE WHEN date_sortie IS NULL THEN quantite ELSE 0 END),0) AS quantite, COALESCE(SUM(mode_acquisition=?),0) AS commandes FROM articles',[MODES[0]])->fetch();
$recent=sql('SELECT * FROM articles ORDER BY date_entree DESC,id DESC LIMIT 5')->fetchAll();
$start=(new DateTimeImmutable('first day of this month'))->modify('-11 months');
$months=[];
for($i=0;$i<12;$i++){ $key=$start->modify('+'.$i.' months')->format('Y-m'); $months[$key]=['month'=>$key,'in'=>0,'out'=>0,'units'=>0]; }
foreach(['date_entree'=>'in','date_sortie'=>'out'] as $field=>$key){
    $rows=sql("SELECT DATE_FORMAT($field,'%Y-%m') AS mois, COUNT(*) AS n, SUM(CASE WHEN date_sortie IS NULL THEN quantite ELSE 0 END) AS disponible FROM articles WHERE $field>=? AND $field<=? GROUP BY mois",[$start->format('Y-m-d'),date('Y-m-d')]);
    foreach($rows as $r) if(isset($months[$r['mois']])) {
        $months[$r['mois']][$key]=(int)$r['n'];
        if($key==='in') $months[$r['mois']]['units']=(int)$r['disponible'];
    }
}
$six=array_slice(array_values($months),-6);
$series=[array_column($six,'in'),array_map(static fn($r)=>$r['in']-$r['out'],$six),array_column($six,'out'),array_column($six,'units')];
$total=(int)$stats['total']; $stock=(int)$stats['disponible']; $bc=(int)$stats['commandes'];
$metrics=[['Total des articles',$total,'Références enregistrées','box-seam','blue',''],['En stock',$stock,'Articles disponibles','box-arrow-in-down','mint','stock'],['Articles sortis',$total-$stock,'Sorties enregistrées','box-arrow-up-right','peach','sorti'],['Quantité en stock',$stats['quantite'],'Unités disponibles','layers','purple','stock']];
require __DIR__.'/header.php';
intro($title,'Retrouvez une vue d’ensemble de votre stock de fournitures.','Espace de gestion',$total?add_button():'');
if ($total===0) welcome_inventory();
?>
<div class="section-heading"><h2>Vue d’ensemble</h2><span class="heading-rule"></span></div>
<div class="stats <?= $total===0?'zero-stats':'' ?>">
<?php foreach($metrics as $index=>[$label,$value,$note,$icon,$tone,$filter]): ?>
<a class="stat entry-in tone-<?= h($tone) ?> <?= $total===0?'zero-stat':'' ?>" href="<?= h(url('articles.php?'.http_build_query(['statut'=>$filter]))) ?>"><div class="stat-top"><span class="icon-tile"><i class="bi bi-<?= h($icon) ?>"></i></span><?= h($label) ?></div><div class="stat-bottom"><strong class="stat-value"><?= h(fmt($value)) ?></strong><?php if($total): ?><span data-series="<?= h(json_encode($series[$index])) ?>" data-tone="<?= h($tone) ?>"></span><?php endif; ?></div><div class="stat-note"><?= h($note) ?></div></a>
<?php endforeach; ?></div>
<?php if($total===0): ?>
<div class="dashboard-grid zero-grid"><section class="panel table-panel"><div class="panel-head"><div><div class="table-heading"><h2>Dernières entrées</h2><span class="count-box">0</span></div><p>Les dernières fournitures enregistrées</p></div><a class="btn btn-white btn-slim" href="<?= h(url('articles.php')) ?>">Voir les articles <i class="bi bi-arrow-right"></i></a></div><div class="table-scroll"><table class="stock-table recent-table"><thead><tr><th>Article</th><th>Quantité</th><th>Fournisseur</th><th>Entrée</th></tr></thead><tbody><tr><td colspan="4" style="padding:0"><?php empty_inventory(false); ?></td></tr></tbody></table></div></section><section class="panel"><div class="panel-head"><div><h2>Modes d’acquisition</h2><p>Répartition de votre inventaire</p></div></div><div class="donut-content" data-acquisition="[0,0]"></div><noscript><p class="panel-pad">0 article. Bon de commande : 0 %. Marché : 0 %.</p></noscript></section></div>
<?php require __DIR__.'/footer.php'; return; endif; ?>
<div class="dashboard-grid"><section class="panel"><div class="panel-head"><div><h2>Mouvements de stock</h2><p>Évolution des entrées et des sorties</p></div><select data-period class="period-select" aria-label="Période affichée"><option value="3">3 derniers mois</option><option value="6" selected>6 derniers mois</option><option value="12">12 derniers mois</option></select></div><div class="chart-area" data-movements="<?= h(json_encode(array_values($months),JSON_THROW_ON_ERROR)) ?>"></div></section>
<section class="panel"><div class="panel-head"><div><h2>Modes d’acquisition</h2><p>Répartition des articles enregistrés</p></div></div><div class="donut-content" data-acquisition="<?= h(json_encode([$bc,$total-$bc])) ?>"></div><noscript><p class="panel-pad">Bon de commande : <?= h($bc) ?>. Marché : <?= h($total-$bc) ?>.</p></noscript></section></div>
<section class="panel table-panel"><div class="panel-head"><div><div class="table-heading"><h2>Dernières entrées</h2><span class="count-box"><?= h(count($recent)) ?></span></div><p>Les derniers articles ajoutés à votre stock</p></div><a class="btn btn-white btn-slim" href="<?= h(url('articles.php')) ?>">Voir les articles <i class="bi bi-arrow-right"></i></a></div><div class="table-scroll"><table class="stock-table recent-table"><thead><tr><th>Article</th><th>Quantité</th><th class="hide-mid">Fournisseur</th><th>Date d’entrée</th><th>Statut</th></tr></thead><tbody>
<?php foreach($recent as $a): ?><tr><td><div class="item-cell"><span class="item-thumb tone-aqua"><i class="bi bi-box-seam"></i></span><div><strong class="item-name"><?= h($a['designation']) ?></strong><small class="item-ref"><?= h($a['numero_article']) ?></small></div></div></td><td class="qty"><?= h(fmt($a['quantite'])) ?></td><td class="hide-mid"><?= h($a['fournisseur']?:'Non renseigné') ?></td><td class="nowrap"><?= h(frdate($a['date_entree'])) ?></td><td><?= badge($a) ?></td></tr><?php endforeach; ?>
<?php if(!$recent): ?><tr><td colspan="5" class="empty-state">Votre inventaire est vide. Ajoutez votre premier article.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__.'/footer.php'; ?>
