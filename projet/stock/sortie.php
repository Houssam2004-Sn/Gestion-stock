<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
if (is_post()) check_csrf();
$id=positive_id((is_post()?$_POST:$_GET)['id']??0); $a=item($id);
if (!$a) { flash('Article indisponible.',true); go('articles.php'); }
if ($a['date_sortie']!==null) { flash('La sortie de cet article est déjà enregistrée.',true); go('bon_sortie.php?id='.$id); }
$benef=is_post()?trim(value($_POST,'beneficiaire')):(string)$a['beneficiaire'];
$date=is_post()?value($_POST,'date_sortie'):date('Y-m-d');
$obs=is_post()?trim(value($_POST,'observation')):(string)$a['observation']; $errors=[];
if (is_post()) {
    if ($benef==='' || mb_strlen($benef)>150) $errors[]='Indiquez un bénéficiaire de 1 à 150 caractères.';
    if (!valid_date($date) || $date<$a['date_entree'] || $date>date('Y-m-d')) $errors[]='La date de sortie doit être comprise entre la date d’entrée et aujourd’hui.';
    if (strlen($obs)>65535) $errors[]='L’observation est trop longue.';
    if (!$errors) {
        try {
            transaction(static function() use($id,$benef,$date,$obs) {
                $locked=item($id,true);
                if (!$locked || $locked['date_sortie']!==null || !hash_equals(fingerprint($locked),value($_POST,'version'))) throw new DomainException('L’article a été modifié. Vérifiez son état avant de recommencer.');
                $q=sql('UPDATE articles SET beneficiaire=?,date_sortie=?,observation=? WHERE id=? AND date_sortie IS NULL',[$benef,$date,$obs!==''?$obs:null,$id]);
                if ($q->rowCount()!==1) throw new DomainException('La sortie ne peut pas être enregistrée une seconde fois.');
                audit('sortie',$locked,$benef.' · '.frdate($date));
            }); flash('Sortie totale enregistrée. Le bon de sortie est prêt.'); go('bon_sortie.php?id='.$id);
        } catch(DomainException $e) { flash($e->getMessage(),true); go('articles.php'); }
    }
}
$title='Enregistrer la sortie'; $active='articles'; require __DIR__.'/header.php';
intro($title,'Attribuez cet article à un bénéficiaire en une seule sortie.','Mouvements de stock');
?>
<div class="form-layout"><form class="panel panel-pad" method="post" action="<?= h(url('sortie.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="version" value="<?= h(is_post()?value($_POST,'version'):fingerprint($a)) ?>">
<?php errors_html($errors); ?><h2 class="section-name">Informations de sortie</h2><div class="form-grid"><div class="full"><?php input_field('Bénéficiaire *','beneficiaire',$benef,'text','required maxlength="150" list="suggest-beneficiaire"'); ?></div>
<?php input_field('Date de sortie *','date_sortie',$date,'date','required min="'.h($a['date_entree']).'" max="'.h(date('Y-m-d')).'"'); ?>
<div class="field"><span>Quantité délivrée</span><div class="control"><?= h(fmt($a['quantite'])) ?> unités</div></div><label class="field full"><span>Observation</span><textarea class="control" name="observation" maxlength="16000" rows="4"><?= h($obs) ?></textarea></label></div>
<div class="form-actions"><a href="<?= h(url('articles.php')) ?>" class="btn btn-white">Annuler</a><button class="btn btn-main" type="submit">Enregistrer la sortie</button></div></form>
<aside class="panel panel-pad"><h2 class="section-name">Article concerné</h2><strong><?= h($a['designation']) ?></strong><p class="item-ref"><?= h($a['numero_article']) ?></p><dl class="kv"><div><dt>Disponible</dt><dd><?= h(fmt($a['quantite'])) ?> unités</dd></div><div><dt>Entrée</dt><dd><?= h(frdate($a['date_entree'])) ?></dd></div></dl><p class="note warn">La sortie est totale et définitive. La quantité d’origine est conservée sur le bon de sortie.</p></aside></div>
<datalist id="suggest-beneficiaire"><?php foreach(suggestions('beneficiaire') as $s): ?><option value="<?= h($s) ?>"></option><?php endforeach; ?></datalist>
<?php require __DIR__.'/footer.php'; ?>
