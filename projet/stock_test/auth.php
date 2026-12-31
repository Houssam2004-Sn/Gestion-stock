<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';

function close_session(): void {
    $_SESSION=[];$c=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$c['path'],'domain'=>$c['domain'],'httponly'=>true,'secure'=>$c['secure'],'samesite'=>'Lax']);
    session_destroy();
}
function user_stamp(array $u): string { return hash('sha256',$u['mot_de_passe_hash'].'|'.$u['role']); }
function current_user(): ?array {
    if(!isset($_SESSION['uid']))return null;
    if(time()-(int)($_SESSION['last']??0)>=INACTIVITE){close_session();go('login.php?expire=1');}
    $u=sql('SELECT * FROM utilisateurs WHERE id=?',[(int)$_SESSION['uid']])->fetch();
    if(!$u||!hash_equals(user_stamp($u),(string)($_SESSION['empreinte']??''))){close_session();go('login.php');}
    if(!defined('GESTOCK_CONTROLE_PASSIF')||!GESTOCK_CONTROLE_PASSIF)$_SESSION['last']=time();
    unset($u['mot_de_passe_hash']);return $u;
}
function admin(): bool { return ($GLOBALS['me']['role']??'')==='admin'; }
function require_admin(): void { if(!admin())go('index.php'); }
function audit(string $action,?int $article,?int $sortie,string $details): void {
    $u=$GLOBALS['me'];
    sql('INSERT INTO journal(action,article_id,sortie_id,utilisateur_id,acteur,details) VALUES(?,?,?,?,?,?)',[$action,$article,$sortie,$u['id'],$u['nom_utilisateur'],$details]);
}
function valid_password(string $p): bool { return mb_check_encoding($p,'UTF-8')&&mb_strlen($p)>=4&&strlen($p)<=72&&!str_contains($p,"\0"); }
function valid_name(string $s): bool { return preg_match('/^[\p{L}\p{N}_.-]{1,50}$/uD',$s)===1; }
function authenticate(string $name,string $password) {
    $name=mb_substr($name,0,200);$now=time();
    $known=valid_name($name)?sql('SELECT id FROM utilisateurs WHERE nom_utilisateur=?',[$name])->fetchColumn():false;
    $keys=[hash('sha256',$known!==false?'compte:'.$known:'nom:'.mb_strtolower($name)),hash('sha256','ip:'.($_SERVER['REMOTE_ADDR']??'local'))];sort($keys);
    if(random_int(1,100)===1)sql('DELETE FROM tentatives_connexion WHERE debut<? AND bloque_jusqua<?',[$now-86400,$now]);
    return transaction(static function() use($name,$password,$keys,$now){
        $limits=[];
        foreach($keys as $key){sql('INSERT INTO tentatives_connexion(cle,debut) VALUES(?,?) ON DUPLICATE KEY UPDATE cle=VALUES(cle)',[$key,$now]);$limits[]=sql('SELECT * FROM tentatives_connexion WHERE cle=? FOR UPDATE',[$key])->fetch();}
        foreach($limits as $r)if((int)$r['bloque_jusqua']>$now)return false;
        $u=valid_name($name)?sql('SELECT * FROM utilisateurs WHERE nom_utilisateur=?',[$name])->fetch():false;
        $hash=$u['mot_de_passe_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $ok=valid_password($password)&&password_verify($password,$hash);
        if($ok&&$u){foreach($keys as $key)sql('DELETE FROM tentatives_connexion WHERE cle=?',[$key]);return $u;}
        foreach($limits as $r){$reset=$now-(int)$r['debut']>=BLOCAGE;$n=($reset?0:(int)$r['echecs'])+1;sql('UPDATE tentatives_connexion SET echecs=?,debut=?,bloque_jusqua=? WHERE cle=?',[$n,$reset?$now:$r['debut'],$n>=5?$now+BLOCAGE:0,$r['cle']]);}
        return false;
    });
}
$me=current_user();
if(!defined('GESTOCK_ENTREE') && !$me)go('login.php');