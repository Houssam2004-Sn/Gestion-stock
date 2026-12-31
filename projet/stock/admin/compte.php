<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin(true);
$errors=[];
if(is_post()){
    check_csrf(); $old=value($_POST,'ancien'); $new=value($_POST,'nouveau');
    if(!valid_password($new)) $errors[]='Choisissez un mot de passe personnel de 8 caractères minimum et 72 octets maximum, différent du mot de passe initial.';
    if($new!==value($_POST,'confirmation')) $errors[]='La confirmation du nouveau mot de passe ne correspond pas.';
    if($new===$old) $errors[]='Le nouveau mot de passe doit être différent de l’ancien.';
    if(!$errors){
        try {
            $hash=transaction(static function() use($me,$old,$new){
                $row=sql('SELECT mot_de_passe_hash FROM utilisateurs WHERE id=? FOR UPDATE',[$me['id']])->fetch();
                if(!$row || strlen($old)>72 || str_contains($old,"\0") || !password_verify($old,$row['mot_de_passe_hash'])) throw new DomainException('Le mot de passe actuel est incorrect.');
                $hash=password_hash($new,PASSWORD_DEFAULT);
                sql('UPDATE utilisateurs SET mot_de_passe_hash=? WHERE id=?',[$hash,$me['id']]); return $hash;
            });
            $next=!empty($_SESSION['rotation'])?'index.php':'admin/compte.php';
            session_regenerate_id(true); $_SESSION['stamp']=hash('sha256',$hash); $_SESSION['last']=time(); $_SESSION['rotation']=false; $_SESSION['csrf']=bin2hex(random_bytes(32));
            flash('Mot de passe changé. Les autres sessions de ce compte sont invalidées.'); go($next);
        } catch(DomainException $e){ $errors[]=$e->getMessage(); }
    }
}
$title='Mon compte'; $active='account'; require dirname(__DIR__).'/header.php';
intro($title,'Gérez le mot de passe du compte administrateur.','Administration');
if(!empty($_SESSION['rotation'])) echo '<p class="note warn section-gap">Remplacez le mot de passe initial avant d’utiliser les fonctions administratives.</p>';
?>
<div class="form-layout"><form class="panel panel-pad" method="post"><?= csrf_field() ?><?php errors_html($errors); ?><h2 class="section-name"><i class="bi bi-key"></i>Changer mon mot de passe</h2><div class="form-grid"><div class="full"><?php input_field('Mot de passe actuel *','ancien','','password','required maxlength="72" autocomplete="current-password"'); ?></div>
<?php input_field('Nouveau mot de passe *','nouveau','','password','required minlength="8" maxlength="72" autocomplete="new-password"'); input_field('Confirmation *','confirmation','','password','required minlength="8" maxlength="72" autocomplete="new-password"'); ?></div><p class="form-help" style="margin-top:12px">8 caractères minimum, 72 octets maximum.</p><div class="form-actions"><button class="btn btn-main" type="submit">Enregistrer le mot de passe</button></div></form>
<aside class="panel panel-pad"><h2 class="section-name">Compte administrateur</h2><dl class="kv"><div><dt>Identifiant</dt><dd><?= h($me['nom_utilisateur']) ?></dd></div><div><dt>Créé le</dt><dd><?= h(frdate($me['created_at'])) ?></dd></div><div><dt>Expiration après inactivité</dt><dd>30 minutes</dd></div></dl></aside></div>
<?php require dirname(__DIR__).'/footer.php'; ?>
