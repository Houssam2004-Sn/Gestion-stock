<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
require_admin();
if (!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','POST'],true)) {
    http_response_code(405); header('Allow: GET, POST'); exit('Méthode non autorisée.');
}
$id=positive_id((is_post()?$_POST:$_GET)['id']??0);
if(is_post()){
    check_csrf();
    try {
        transaction(static function() use($id){
            $a=item($id,true);
            if(!$a || !hash_equals(fingerprint($a),value($_POST,'version'))) throw new DomainException('L’article a changé ou n’existe plus. Suppression annulée.');
            audit('suppression',$a); sql('DELETE FROM articles WHERE id=?',[$id]);
        }); flash('Article supprimé définitivement.');
    } catch(DomainException $e) { flash($e->getMessage(),true); }
    go('articles.php');
}
$a=item($id); if(!$a)go('articles.php');
$title='Confirmer la suppression'; $active='articles'; require __DIR__.'/header.php';
intro($title,'Cette action est irréversible. Le journal d’activité sera conservé.','Administration');
?>
<form class="panel panel-pad" method="post" action="<?= h(url('delete.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="version" value="<?= h(fingerprint($a)) ?>"><p>Supprimer l’article <strong><?= h($a['numero_article']) ?> · <?= h($a['designation']) ?></strong> et ses <?= h(fmt($a['quantite'])) ?> unités ?</p><div class="form-actions"><a class="btn btn-white" href="<?= h(url('articles.php')) ?>">Annuler</a><button class="btn btn-danger" type="submit">Supprimer définitivement</button></div></form>
<?php require __DIR__.'/footer.php'; ?>
