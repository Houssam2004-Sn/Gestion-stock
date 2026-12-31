<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
allow('GET','POST');$err=[];
if(is_post()){
    check_csrf();$old=raw($_POST,'ancien');$new=raw($_POST,'nouveau');
    if(!valid_password($new))$err[]='Le nouveau mot de passe doit contenir au moins 4 caractères et au plus 72 octets.';
    if($new!==raw($_POST,'confirmation'))$err[]='La confirmation ne correspond pas.';
    if($new===$old)$err[]='Le nouveau mot de passe doit être différent.';
    if(!$err){try{
        $updated=transaction(static function()use($me,$old,$new){
            $u=sql('SELECT * FROM utilisateurs WHERE id=? FOR UPDATE',[$me['id']])->fetch();
            if(!$u||strlen($old)>72||str_contains($old,"\0")||!password_verify($old,$u['mot_de_passe_hash']))throw new DomainException('Le mot de passe actuel est incorrect.');
            $u['mot_de_passe_hash']=password_hash($new,PASSWORD_DEFAULT);sql('UPDATE utilisateurs SET mot_de_passe_hash=? WHERE id=?',[$u['mot_de_passe_hash'],$me['id']]);
            audit('modification',null,null,'Changement du mot de passe personnel.');return $u;
        });if(!session_regenerate_id(true)){close_session();go('login.php');}$_SESSION['empreinte']=user_stamp($updated);$_SESSION['csrf']=bin2hex(random_bytes(32));$_SESSION['last']=time();flash('Mot de passe modifié. Les autres sessions sont invalidées.');go('compte.php');
    }catch(DomainException $e){$err[]=$e->getMessage();}}
}
$title='Mon compte';$active='account';require __DIR__.'/header.php';intro($title,'Consultez votre profil et gérez votre mot de passe.','Préférences');
?>
<div class="form-layout"><form method="post" class="panel panel-pad"><?=csrf_field()?><?php errors($err); ?><h2 class="section-name">Changer mon mot de passe</h2><div class="form-grid"><div class="full"><?php field('Mot de passe actuel *','ancien','','password','required maxlength="72" autocomplete="current-password"'); ?></div><?php field('Nouveau mot de passe *','nouveau','','password','required minlength="4" maxlength="72" autocomplete="new-password"');field('Confirmation *','confirmation','','password','required minlength="4" maxlength="72" autocomplete="new-password"'); ?></div><p class="form-help" style="margin-top:12px">4 caractères minimum. Les mots de passe uniquement numériques sont acceptés.</p><div class="form-actions"><button class="btn btn-main" type="submit">Enregistrer le mot de passe</button></div></form><aside class="panel panel-pad"><h2 class="section-name">Mon profil</h2><dl class="kv"><div><dt>Identifiant</dt><dd><?=h($me['nom_utilisateur'])?></dd></div><div><dt>Rôle</dt><dd><?=admin()?'Administrateur':'Utilisateur'?></dd></div><div><dt>Création</dt><dd><?=h(frdate($me['created_at']))?></dd></div><div><dt>Inactivité maximale</dt><dd>30 minutes</dd></div></dl></aside></div>
<?php require __DIR__.'/footer.php'; ?>