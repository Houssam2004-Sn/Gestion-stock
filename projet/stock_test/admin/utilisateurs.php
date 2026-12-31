<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin();allow('GET','POST');$req=is_post()?$_POST:$_GET;$op=val($req,'operation');$err=[];
if(is_post())check_csrf();
if(!in_array($op,['','creer','mot_de_passe','supprimer'],true)){http_response_code(400);exit('Opération invalide.');}
$id=in_array($op,['mot_de_passe','supprimer'],true)?ident($req):0;
$target=$id?sql('SELECT id,nom_utilisateur,role,created_at FROM utilisateurs WHERE id=?',[$id])->fetch():null;
if($id&&!$target){flash('Compte introuvable.',true);go('admin/utilisateurs.php');}
if($id===(int)$me['id']){if($op==='mot_de_passe')go('compte.php');flash('Vous ne pouvez pas supprimer votre compte.',true);go('admin/utilisateurs.php');}
$name=val($_POST,'nom');$role=val($_POST,'role');
if(is_post()){
    $pwd=raw($_POST,'nouveau');
    if($op==='')$err[]='Choisissez une opération.';
    if($op==='creer'&&(!valid_name($name)||!in_array($role,['admin','utilisateur'],true)))$err[]='Vérifiez le rôle et le nom (1 à 50 lettres, chiffres, points, tirets ou soulignements).';
    if($op!=='supprimer'&&(!valid_password($pwd)||$pwd!==raw($_POST,'confirmation')))$err[]='Mot de passe invalide ou confirmation différente : 4 caractères minimum, 72 octets maximum.';
    if($op==='supprimer'&&raw($_POST,'confirmer')!=='oui')$err[]='La suppression doit être confirmée.';
    if(!$err){try{transaction(static function()use($id,$op,$name,$role,$pwd,$me){
        $all=sql('SELECT id,nom_utilisateur,role FROM utilisateurs ORDER BY id FOR UPDATE')->fetchAll();$map=array_column($all,null,'id');
        if(($map[$me['id']]['role']??'')!=='admin')throw new DomainException('Opération non autorisée.');
        if($op==='creer'){
            if(sql('SELECT id FROM utilisateurs WHERE nom_utilisateur=?',[$name])->fetch())throw new DomainException('Ce nom d’utilisateur existe déjà.');
            sql('INSERT INTO utilisateurs(nom_utilisateur,mot_de_passe_hash,role) VALUES(?,?,?)',[$name,password_hash($pwd,PASSWORD_DEFAULT),$role]);
            audit('ajout',null,null,'Création du compte '.$name.' ('.$role.').');
        }else{
            if(!isset($map[$id])||$id===(int)$me['id'])throw new DomainException('Opération indisponible pour ce compte.');
            if($op==='supprimer'){
                if($map[$id]['role']==='admin'&&count(array_filter($all,static fn($u)=>$u['role']==='admin'))<=1)throw new DomainException('Le dernier administrateur doit être conservé.');
                sql('DELETE FROM utilisateurs WHERE id=?',[$id]);audit('suppression',null,null,'Suppression du compte '.$map[$id]['nom_utilisateur'].'.');
            }else{sql('UPDATE utilisateurs SET mot_de_passe_hash=? WHERE id=?',[password_hash($pwd,PASSWORD_DEFAULT),$id]);audit('modification',null,null,'Renouvellement du mot de passe du compte '.$map[$id]['nom_utilisateur'].'.');}
        }
    });flash(['creer'=>'Compte créé.','mot_de_passe'=>'Mot de passe renouvelé. Les anciennes sessions sont invalidées.','supprimer'=>'Compte supprimé. Son historique est conservé.'][$op]);go('admin/utilisateurs.php');}
    catch(DomainException $e){$err[]=$e->getMessage();}catch(PDOException $e){if((string)$e->getCode()==='23000')$err[]='Ce nom est déjà utilisé.';else throw $e;}}
}
$users=sql('SELECT id,nom_utilisateur,role,created_at FROM utilisateurs ORDER BY nom_utilisateur')->fetchAll();
$title='Utilisateurs';$active='users';require dirname(__DIR__).'/header.php';intro($title,'Gérez les accès à l’inventaire partagé.','Administration',$op===''?button('admin/utilisateurs.php?operation=creer','Créer un utilisateur','plus-lg','btn-main'):'');
?>
<?php if($op!==''): ?><form method="post" action="<?=h(url('admin/utilisateurs.php'))?>" class="panel panel-pad section-gap"><?=csrf_field()?><input type="hidden" name="operation" value="<?=h($op)?>"><input type="hidden" name="id" value="<?=$id?>"><?php errors($err); ?>
<?php if($op==='supprimer'): ?><h2 class="section-name">Supprimer le compte <?=h($target['nom_utilisateur'])?> ?</h2><p>Ses accès seront révoqués. Ses sorties et son historique seront conservés.</p><input type="hidden" name="confirmer" value="oui">
<?php else: ?><h2 class="section-name"><?=$op==='creer'?'Nouveau compte':'Changer le mot de passe de '.h($target['nom_utilisateur'])?></h2><div class="form-grid"><?php if($op==='creer'): ?><?php field('Nom d’utilisateur *','nom',$name,'text','required maxlength="50" autocomplete="off"'); ?><label class="field"><span>Rôle *</span><select class="control" name="role"><option value="utilisateur">Utilisateur</option><option value="admin" <?=$role==='admin'?'selected':''?>>Administrateur</option></select></label><?php endif;field('Mot de passe *','nouveau','','password','required minlength="4" maxlength="72" autocomplete="new-password"');field('Confirmation *','confirmation','','password','required minlength="4" maxlength="72" autocomplete="new-password"'); ?></div><p class="form-help" style="margin-top:10px">Les identifiants et mots de passe numériques sont autorisés. Les zéros initiaux sont conservés.</p><?php endif; ?>
<div class="form-actions"><?=button('admin/utilisateurs.php','Annuler','arrow-left')?><button type="submit" class="btn <?=$op==='supprimer'?'btn-danger':'btn-main'?>"><?=h(['creer'=>'Créer le compte','mot_de_passe'=>'Enregistrer','supprimer'=>'Supprimer définitivement'][$op])?></button></div></form><?php endif; ?>
<section class="panel table-panel"><div class="panel-head"><h2>Comptes enregistrés <span class="count-box"><?=count($users)?></span></h2></div><div class="table-scroll"><table class="stock-table"><thead><tr><th>Utilisateur</th><th>Rôle</th><th>Création</th><th class="right">Actions</th></tr></thead><tbody><?php foreach($users as $u):$own=(int)$u['id']===(int)$me['id']; ?><tr><td><?=h($u['nom_utilisateur'])?><?=$own?' (vous)':''?></td><td><span class="tag"><?=$u['role']==='admin'?'Administrateur':'Utilisateur'?></span></td><td><?=h(frdate($u['created_at']))?></td><td><div class="list-actions"><?=button($own?'compte.php':'admin/utilisateurs.php?operation=mot_de_passe&id='.(int)$u['id'],'Mot de passe','key','btn-white btn-slim')?><?php if(!$own): ?><a class="icon-btn danger-text" href="<?=h(url('admin/utilisateurs.php?operation=supprimer&id='.(int)$u['id']))?>" title="Supprimer ce compte" aria-label="Supprimer ce compte"><i class="bi bi-trash"></i></a><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require dirname(__DIR__).'/footer.php'; ?>