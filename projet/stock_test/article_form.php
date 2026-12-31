<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('GET','POST');$id=ident(is_post()?$_POST:$_GET,'id',true);
if($id)require_admin();
if(is_post())check_csrf();
$a=$id?stock_item($id):null;
$v=$a?:['numero_article'=>'','designation'=>'','quantite'=>'','date_entree'=>date('Y-m-d'),'fournisseur'=>'','mode_acquisition'=>'','observation'=>''];
$err=[];
if(is_post()){
    foreach(['numero_article','designation','quantite','date_entree','fournisseur','mode_acquisition','observation'] as $k)$v[$k]=val($_POST,$k);
    foreach(['numero_article'=>[50,'Le numéro'],'designation'=>[255,'La désignation'],'mode_acquisition'=>[150,'Le mode d’acquisition']] as $k=>[$max,$label])if($v[$k]===''||mb_strlen($v[$k])>$max)$err[]="$label doit contenir de 1 à $max caractères.";
    if(!quantity($v['quantite']))$err[]='La quantité initiale doit être un entier compris entre 0 et 2 147 483 647.';
    if(!valid_date($v['date_entree'])||$v['date_entree']>date('Y-m-d'))$err[]='La date d’entrée doit être valide et non future.';
    if(mb_strlen($v['fournisseur'])>150)$err[]='Le fournisseur est limité à 150 caractères.';
    if(strlen($v['observation'])>65535)$err[]='L’observation est trop longue.';
    if(!$err){
        try{$saved=transaction(static function()use($id,$v){
            $args=[$v['numero_article'],$v['designation'],(int)$v['quantite'],$v['date_entree'],$v['fournisseur']===''?null:$v['fournisseur'],$v['mode_acquisition'],$v['observation']===''?null:$v['observation']];
            if($id){
                require_admin();[$old,$moves,$sum]=locked_stock($id);assert_version($old);
                if((int)$v['quantite']<$sum)throw new DomainException('La quantité initiale ne peut pas être inférieure au total déjà sorti.');
                foreach($moves as $s)if($v['date_entree']>$s['date_sortie'])throw new DomainException('Une sortie précède la nouvelle date d’entrée.');
                sql('UPDATE articles SET numero_article=?,designation=?,quantite=?,date_entree=?,fournisseur=?,mode_acquisition=?,observation=? WHERE id=?',array_merge($args,[$id]));
                audit('modification',$id,null,$v['numero_article'].' · '.$v['designation'].' · Quantité initiale : '.$v['quantite']);return $id;
            }
            sql('INSERT INTO articles(numero_article,designation,quantite,date_entree,fournisseur,mode_acquisition,observation) VALUES(?,?,?,?,?,?,?)',$args);
            $new=(int)db()->lastInsertId();audit('ajout',$new,null,$v['numero_article'].' · '.$v['designation'].' · '.$v['quantite'].' unités');return $new;
        });flash($id?'Article modifié.':'Article ajouté au stock.');go('article_view.php?id='.$saved);}
        catch(DomainException $e){$err[]=$e->getMessage();}
    }
}
$suppliers=sql("SELECT DISTINCT fournisseur FROM articles WHERE fournisseur IS NOT NULL AND fournisseur<>'' ORDER BY fournisseur")->fetchAll(PDO::FETCH_COLUMN);
$title=$id?'Modifier l’article':'Ajouter un article';$active=$id?'list':'new';require __DIR__.'/header.php';
intro($title,'Renseignez la référence, sa quantité initiale et son acquisition.','Inventaire');
?>
<div class="form-layout"><form method="post" action="<?=h(url('article_form.php'))?>" class="panel panel-pad"><?=csrf_field()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="version" value="<?=h($a?(is_post()?raw($_POST,'version'):stamp($a)):'')?>"><?php errors($err); ?><h2 class="section-name">Informations de l’article</h2><div class="form-grid">
<?php field('Numéro d’article *','numero_article',$v['numero_article'],'text','required maxlength="50"');field('Quantité initiale *','quantite',$v['quantite'],'number','required min="0" max="2147483647" step="1"'); ?><div class="full"><?php field('Désignation *','designation',$v['designation'],'text','required maxlength="255"'); ?></div>
<?php field('Date d’entrée *','date_entree',$v['date_entree'],'date','required max="'.date('Y-m-d').'"');field('Fournisseur','fournisseur',$v['fournisseur'],'text','list="fournisseurs" maxlength="150"'); ?><div class="full"><?php field('Mode d’acquisition *','mode_acquisition',$v['mode_acquisition'],'text','required maxlength="150" list="acquisitions" placeholder="Saisir le libellé complet"'); ?></div><label class="field full"><span>Observation</span><textarea name="observation" class="control" rows="3" maxlength="16000"><?=h($v['observation'])?></textarea></label></div><div class="form-actions"><?=button('articles.php','Annuler','arrow-left')?><button type="submit" class="btn btn-main"><?=$id?'Enregistrer les modifications':'Ajouter l’article'?></button></div></form><aside class="panel panel-pad"><h2 class="section-name">Suivi des quantités</h2><p class="note">Le stock restant correspond à la quantité initiale moins la somme des sorties. Le bénéficiaire et la date de délivrance sont saisis pour chaque sortie.</p><p class="form-help" style="margin-top:12px">* Champs obligatoires</p></aside></div>
<datalist id="fournisseurs"><?php foreach($suppliers as $s): ?><option value="<?=h($s)?>"></option><?php endforeach; ?></datalist><datalist id="acquisitions"><option value="Bon de commande N° "></option><option value="Marché N° "></option></datalist>
<?php require __DIR__.'/footer.php'; ?>