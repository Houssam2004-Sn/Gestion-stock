<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
$request=is_post()?$_POST:$_GET;
$rawId=$request['id']??'0';
if (!is_string($rawId) || !preg_match('/^(0|[1-9][0-9]{0,9})$/D',$rawId) || (float)$rawId>2147483647) {
    http_response_code(400); exit('Référence invalide.');
}
$id=(int)$rawId;
if ($id>0) require_admin();
if (is_post()) check_csrf();
$a=$id?item($id):null;
if ($id && !$a) { flash('Article indisponible.',true); go('articles.php'); }
$v=$a?:['numero_article'=>'','designation'=>'','quantite'=>'','date_entree'=>date('Y-m-d'),'fournisseur'=>'','mode_acquisition'=>MODES[0],'beneficiaire'=>'','observation'=>''];
$fields=['numero_article','designation','quantite','date_entree','fournisseur','mode_acquisition','beneficiaire','observation'];
$errors=[];
if (is_post()) {
    foreach($fields as $k) $v[$k]=trim(value($_POST,$k));
    if ($v['numero_article']==='' || mb_strlen($v['numero_article'])>50) $errors[]='Indiquez un numéro d’article de 1 à 50 caractères.';
    if ($v['designation']==='' || mb_strlen($v['designation'])>255) $errors[]='La désignation doit contenir de 1 à 255 caractères.';
    if (!preg_match('/^\d+$/D',$v['quantite']) || (float)$v['quantite']>2147483647) $errors[]='La quantité doit être un entier compris entre 0 et 2 147 483 647.';
    if (!valid_date($v['date_entree']) || $v['date_entree']>date('Y-m-d')) $errors[]='La date d’entrée doit être valide et ne peut pas être future.';
    if (!in_array($v['mode_acquisition'],MODES,true)) $errors[]='Choisissez un mode d’acquisition valide.';
    if (mb_strlen($v['fournisseur'])>150 || mb_strlen($v['beneficiaire'])>150) $errors[]='Fournisseur et bénéficiaire : 150 caractères maximum par champ.';
    if (strlen($v['observation'])>65535) $errors[]='L’observation dépasse la capacité du champ texte.';
    if ($a && $a['date_sortie']!==null) {
        if ($v['beneficiaire']==='') $errors[]='Un article sorti doit conserver un bénéficiaire.';
        if ($v['date_entree']>$a['date_sortie']) $errors[]='La date d’entrée ne peut pas suivre la date de sortie.';
    }
    if (!$errors) {
        try {
            transaction(static function() use($id,$v) {
                $params=[$v['numero_article'],$v['designation'],(int)$v['quantite'],$v['date_entree'],$v['fournisseur']!==''?$v['fournisseur']:null,$v['mode_acquisition'],$v['beneficiaire']!==''?$v['beneficiaire']:null,$v['observation']!==''?$v['observation']:null];
                if ($id) {
                    require_admin(); $old=item($id,true);
                    if (!$old || !hash_equals(fingerprint($old),value($_POST,'version'))) throw new DomainException('Cet article a changé. Rechargez sa fiche avant de le modifier.');
                    sql('UPDATE articles SET numero_article=?,designation=?,quantite=?,date_entree=?,fournisseur=?,mode_acquisition=?,beneficiaire=?,observation=? WHERE id=?',array_merge($params,[$id]));
                    audit('modification',array_merge($v,['id'=>$id]));
                } else {
                    sql('INSERT INTO articles (numero_article,designation,quantite,date_entree,fournisseur,mode_acquisition,beneficiaire,observation) VALUES (?,?,?,?,?,?,?,?)',$params);
                    $newId=(int)db()->lastInsertId(); audit('ajout',array_merge($v,['id'=>$newId]));
                }
            });
            flash($id?'Article modifié.':'Article ajouté au stock.'); go('articles.php');
        } catch (DomainException $e) { flash($e->getMessage(),true); go('articles.php'); }
    }
}
$title=$id?'Modifier l’article':'Ajouter un article'; $active=$id?'articles':'new';
require __DIR__.'/header.php';
intro($title,$id?'Mise à jour de la référence.':'Enregistrez une nouvelle fourniture dans votre inventaire.','Gestion des articles');
?>
<div class="form-layout"><form class="panel panel-pad" method="post" action="<?= h(url('article_form.php')) ?>">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="version" value="<?= h($a?(is_post()?value($_POST,'version'):fingerprint($a)):'') ?>">
<?php errors_html($errors); ?><h2 class="section-name">Informations de l’article</h2><div class="form-grid">
<?php input_field('Numéro d’article *','numero_article',$v['numero_article'],'text','required maxlength="50"'); input_field('Quantité *','quantite',$v['quantite'],'number','required min="0" max="2147483647" step="1"'); ?>
<div class="full"><?php input_field('Désignation *','designation',$v['designation'],'text','required maxlength="255"'); ?></div>
<?php input_field('Date d’entrée *','date_entree',$v['date_entree'],'date','required max="'.h($a['date_sortie']??date('Y-m-d')).'"'); ?>
<label class="field"><span>Mode d’acquisition *</span><select class="control" name="mode_acquisition" required><?php foreach(MODES as $m): ?><option value="<?= h($m) ?>" <?= $m===$v['mode_acquisition']?'selected':'' ?>><?= h($m) ?></option><?php endforeach; ?></select></label>
</div><div class="rule"></div><h2 class="section-name">Provenance et affectation</h2><div class="form-grid">
<?php input_field('Fournisseur','fournisseur',$v['fournisseur'],'text','maxlength="150" list="suggest-fournisseur"'); input_field('Bénéficiaire','beneficiaire',$v['beneficiaire'],'text','maxlength="150" list="suggest-beneficiaire" '.(!empty($a['date_sortie'])?'required':'')); ?>
<label class="field full"><span>Observation</span><textarea class="control" name="observation" rows="3" maxlength="16000"><?= h($v['observation']) ?></textarea></label></div>
<div class="form-actions"><a class="btn btn-white" href="<?= h(url('articles.php')) ?>">Annuler</a><button class="btn btn-main" type="submit"><?= $id?'Enregistrer les modifications':'Ajouter l’article' ?></button></div></form>
<aside class="panel panel-pad"><h2 class="section-name">Statut de l’article</h2><?= badge($a?:['date_sortie'=>null]) ?><div class="rule"></div><p class="note">Un article reste en stock tant que sa date de sortie est vide. Toute sortie concerne la quantité totale.</p><p class="form-help" style="margin-top:12px">* Champs obligatoires</p></aside></div>
<?php foreach(['fournisseur','beneficiaire'] as $column): ?><datalist id="suggest-<?= h($column) ?>"><?php foreach(suggestions($column) as $s): ?><option value="<?= h($s) ?>"></option><?php endforeach; ?></datalist><?php endforeach; ?>
<?php require __DIR__.'/footer.php'; ?>
