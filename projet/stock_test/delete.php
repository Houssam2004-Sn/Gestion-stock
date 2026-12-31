<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_admin();allow('POST');check_csrf();
if(raw($_POST,'confirmation')!=='supprimer'){http_response_code(422);exit('Confirmation obligatoire.');}
$id=ident($_POST);$type=val($_POST,'type');
if(!in_array($type,['article','sortie'],true)){http_response_code(400);exit('Objet invalide.');}
try{
    $back=transaction(static function()use($id,$type){
        if($type==='article'){
            [$a,$moves]=locked_stock($id);assert_version($a);
            audit('suppression',$id,null,'Article supprimé : '.$a['numero_article'].' · '.$a['designation'].' · '.count($moves).' sortie(s) associée(s).');
            sql('DELETE FROM articles WHERE id=?',[$id]);return 'articles.php';
        }
        $aid=sql('SELECT article_id FROM sorties WHERE id=?',[$id])->fetchColumn();
        if($aid===false)throw new DomainException('Cette sortie n’existe plus.');
        [$a,$moves,$sum,$reste]=locked_stock((int)$aid);$s=null;
        foreach($moves as $row)if((int)$row['id']===$id)$s=$row;
        if(!$s)throw new DomainException('Cette sortie n’existe plus.');assert_version($s);
        audit('suppression',(int)$aid,$id,'Sortie supprimée : '.receipt_ref($s).' · '.$s['quantite'].' unités · '.$s['beneficiaire'].' · Nouveau reste : '.($reste+(int)$s['quantite']));
        sql('DELETE FROM sorties WHERE id=? AND article_id=?',[$id,$aid]);return 'article_view.php?id='.(int)$aid;
    });flash('Suppression enregistrée. Le journal est conservé.');go($back);
}catch(DomainException $e){flash($e->getMessage(),true);go('articles.php');}