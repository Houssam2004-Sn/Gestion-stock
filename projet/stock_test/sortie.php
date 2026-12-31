<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('GET','POST');$req=is_post()?$_POST:$_GET;$sid=ident($req,'id',true);
if($sid)require_admin();if(is_post())check_csrf();
$s=$sid?sql('SELECT * FROM sorties WHERE id=?',[$sid])->fetch():null;
if($sid&&!$s){flash('Sortie introuvable.',true);go('articles.php');}
$aid=$s?(int)$s['article_id']:ident($req,'article_id');$a=stock_item($aid);
$available=(int)$a['reste']+(int)($s['quantite']??0);
if(!$sid&&$available<1){flash('Cet article est épuisé.',true);go('article_view.php?id='.$aid);}
$v=$s?:['quantite'=>'','beneficiaire'=>'','date_sortie'=>date('Y-m-d'),'observation'=>''];$err=[];
if(is_post()){
    foreach(['quantite','beneficiaire','date_sortie','observation'] as $key)$v[$key]=val($_POST,$key);
    if(!quantity($v['quantite'],1))$err[]='La quantité sortie doit être un entier strictement positif.';
    if($v['beneficiaire']===''||mb_strlen($v['beneficiaire'])>150)$err[]='Indiquez un bénéficiaire de 1 à 150 caractères.';
    if(!valid_date($v['date_sortie'])||$v['date_sortie']>date('Y-m-d'))$err[]='La date de sortie doit être valide et non future.';
    if(strlen($v['observation'])>65535)$err[]='L’observation est trop longue.';
    if(!$err){try{
        $saved=transaction(static function()use($aid,$sid,$v,$me){
            [$article,$moves,$total,$remaining]=locked_stock($aid);$previous=0;
            if(!hash_equals(stamp($article),raw($_POST,'stock_version')))throw new DomainException('Le stock a changé. Rechargez la fiche avant de confirmer.');
            if($sid){require_admin();$found=null;foreach($moves as $m)if((int)$m['id']===$sid)$found=$m;
                if(!$found)throw new DomainException('Cette sortie a été supprimée.');assert_version($found);$previous=(int)$found['quantite'];}
            $q=(int)$v['quantite'];$max=$remaining+$previous;
            if($q<1||$q>$max)throw new DomainException('Quantité indisponible. Maximum autorisé : '.fmt($max).' unités.');
            if($v['date_sortie']<$article['date_entree'])throw new DomainException('La sortie ne peut pas précéder l’entrée de l’article.');
            $values=[$q,$v['beneficiaire'],$v['date_sortie'],$v['observation']===''?null:$v['observation']];
            if($sid){sql('UPDATE sorties SET quantite=?,beneficiaire=?,date_sortie=?,observation=? WHERE id=? AND article_id=?',array_merge($values,[$sid,$aid]));$id=$sid;}
            else{sql('INSERT INTO sorties(quantite,beneficiaire,date_sortie,observation,article_id,utilisateur_id) VALUES(?,?,?,?,?,?)',array_merge($values,[$aid,$me['id']]));$id=(int)db()->lastInsertId();}
            audit($sid?'modification':'sortie',$aid,$id,($sid?'Correction de sortie : ':'Sortie : ').$article['numero_article'].' · '.$q.' unités · '.$v['beneficiaire'].' · Reste : '.($max-$q));
            return $id;
        });flash($sid?'Sortie corrigée.':'Sortie enregistrée. Votre bon est prêt.');go('bon_sortie.php?id='.$saved);
    }catch(DomainException $e){$err[]=$e->getMessage();}}
}
$benef=sql("SELECT DISTINCT beneficiaire FROM sorties WHERE beneficiaire<>'' ORDER BY beneficiaire")->fetchAll(PDO::FETCH_COLUMN);
$title=$sid?'Modifier la sortie':'Enregistrer une sortie';$active='list';require __DIR__.'/header.php';
intro($title,'Délivrez la quantité nécessaire sans sortir tout le stock.','Mouvements');
?>
<div class="form-layout"><form method="post" action="<?=h(url('sortie.php'))?>" class="panel panel-pad">
<?=csrf_field()?><input type="hidden" name="id" value="<?=$sid?>"><input type="hidden" name="article_id" value="<?=$aid?>"><input type="hidden" name="stock_version" value="<?=h(is_post()?raw($_POST,'stock_version'):stamp($a))?>"><input type="hidden" name="version" value="<?=h($s?(is_post()?raw($_POST,'version'):stamp($s)):'')?>">
<?php errors($err); ?><h2 class="section-name">Informations de sortie</h2><div class="form-grid">
<?php field('Quantité à délivrer *','quantite',$v['quantite'],'number','required min="1" max="'.$available.'" step="1" data-out-quantity');field('Date de sortie *','date_sortie',$v['date_sortie'],'date','required min="'.h($a['date_entree']).'" max="'.date('Y-m-d').'"'); ?>
<div class="full"><?php field('Bénéficiaire *','beneficiaire',$v['beneficiaire'],'text','required maxlength="150" list="beneficiaires"'); ?></div><label class="field full"><span>Observation</span><textarea class="control" name="observation" maxlength="16000" rows="3"><?=h($v['observation'])?></textarea></label></div>
<div class="form-actions"><?=button('article_view.php?id='.$aid,'Annuler','arrow-left')?><button class="btn btn-main" type="submit"><?=$sid?'Enregistrer la correction':'Enregistrer une sortie'?></button></div></form>
<aside class="panel panel-pad"><h2 class="section-name"><?=h($a['designation'])?></h2><p class="item-ref"><?=h($a['numero_article'])?></p><dl class="kv"><div><dt>Quantité initiale</dt><dd><?=h(fmt($a['quantite']))?></dd></div><div><dt>Déjà sorti</dt><dd><?=h(fmt($a['sorti']))?></dd></div><div><dt>Reste actuel</dt><dd><?=h(fmt($a['reste']))?></dd></div><div><dt>Après cette opération</dt><dd data-projected data-available="<?=$available?>"><?=h(fmt($available-(int)$v['quantite']))?></dd></div></dl><p class="note">Le disponible est vérifié de nouveau sur le serveur au moment de la validation.</p></aside></div>
<datalist id="beneficiaires"><?php foreach($benef as $b): ?><option value="<?=h($b)?>"></option><?php endforeach; ?></datalist>
<?php require __DIR__.'/footer.php'; ?>