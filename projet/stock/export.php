<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_admin();
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') {
    http_response_code(405); header('Allow: GET'); exit('Méthode non autorisée.');
}
[$where,$args,$filters,$errors]=article_filters($_GET);
if($errors){ flash('Les filtres sont invalides. Corrigez-les avant l’export.',true); go('articles.php'); }
$rows=sql('SELECT * FROM articles'.$where.' ORDER BY date_entree DESC,id DESC',$args);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="articles_'.date('Y-m-d').'.csv"');
$out=fopen('php://output','wb'); fwrite($out,"\xEF\xBB\xBF");
fputcsv($out,['Numéro article','Désignation','Quantité','Date d’entrée','Fournisseur','Mode d’acquisition','Statut','Bénéficiaire','Date de sortie','Observation'],';','"','');
while($a=$rows->fetch()){
    $line=[$a['numero_article'],$a['designation'],$a['quantite'],$a['date_entree'],$a['fournisseur'],$a['mode_acquisition'],state($a),$a['beneficiaire'],$a['date_sortie'],$a['observation']];
    // Neutraliser les formules avant l'ouverture du fichier dans Excel.
    $line=array_map(static function($value): string { $s=(string)($value??''); return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$s)?"'".$s:$s; },$line);
    fputcsv($out,$line,';','"','');
}
fclose($out); exit;
