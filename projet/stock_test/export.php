<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_admin();allow('GET');
[$where,$params,$f,$err]=filters($_GET,true);
if($err){flash(implode(' ',$err),true);go('articles.php');}
$query='SELECT s.id,s.quantite,s.beneficiaire,s.date_sortie,s.observation,a.numero_article,a.designation,a.quantite AS initiale,a.mode_acquisition,a.fournisseur,a.date_entree,a.quantite-t.livre AS reste_actuel,a.quantite-(SELECT SUM(x.quantite) FROM sorties x WHERE x.article_id=a.id AND x.id<=s.id) AS reste_bon'.stock_from().' JOIN sorties s ON s.article_id=a.id'.$where.' ORDER BY a.id,s.id';
$rows=sql($query,$params);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="sorties_'.date('Y-m-d').'.csv"');
$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
fputcsv($out,['Bon de sortie','Numéro article','Désignation','Quantité initiale','Mode d’acquisition','Fournisseur','Date d’entrée','Quantité sortie','Bénéficiaire','Date de sortie','Reste après ce bon','Reste actuel','Observation'],';','"','');
while($r=$rows->fetch()){
    $line=[receipt_ref($r),$r['numero_article'],$r['designation'],$r['initiale'],$r['mode_acquisition'],$r['fournisseur'],$r['date_entree'],$r['quantite'],$r['beneficiaire'],$r['date_sortie'],$r['reste_bon'],$r['reste_actuel'],$r['observation']];
    $line=array_map(static function($v){$s=(string)($v??'');return preg_match('/^\s*[=+@-]|^[\t\r\n]/u',$s)?"'".$s:$s;},$line);
    fputcsv($out,$line,';','"','');
}
fclose($out);exit;