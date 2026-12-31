<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';

// Une visite publique ne demande aucune authentification.
// Chaque opération privée appelle require_admin() avant de lire ou d'écrire.
function is_admin(): bool {
    return isset($GLOBALS['me']) && empty($_SESSION['rotation']);
}

function require_admin(bool $allowRotation=false): void {
    if (!isset($GLOBALS['me'])) {
        http_response_code(403);
        exit('Cette opération n’est pas autorisée.');
    }
    if (!$allowRotation && !empty($_SESSION['rotation'])) {
        go('admin/compte.php');
    }
}

function end_session(): void {
    $_SESSION=[];
    $p=session_get_cookie_params();
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    session_destroy();
}
// Le cookie anonyme sert au jeton CSRF, pas à l'authentification.
function current_admin(bool $touch=true): ?array {
    if (($_SESSION['admin_id']??null)!==1) return null;
    $expired=time()-(int)($_SESSION['last']??0)>=SESSION_TIMEOUT;
    $u=$expired ? false : sql('SELECT id,nom_utilisateur,mot_de_passe_hash,created_at FROM utilisateurs WHERE id=? AND nom_utilisateur=?',[1,'admin'])->fetch();
    if (!$u || !hash_equals(hash('sha256',$u['mot_de_passe_hash']),(string)($_SESSION['stamp']??''))) {
        $_SESSION=[];
        session_regenerate_id(true);
        return null;
    }
    if ($touch) $_SESSION['last']=time();
    unset($u['mot_de_passe_hash']);
    return $u;
}
function audit(string $action,array $a,string $extra=''): void {
    $auteur=is_admin()?'Administrateur':'Visiteur anonyme';
    $details=$auteur.' : '.$a['numero_article'].' · '.$a['designation'].' · '.fmt($a['quantite']).' unités'.($extra!==''?' · '.$extra:'');
    sql('INSERT INTO journal (action,article_id,details) VALUES (?,?,?)',[$action,$a['id'],$details]);
}
function login_attempt(string $name,string $password) {
    // Avant l'initialisation, une visite du formulaire ne doit créer aucune ligne.
    $u=sql('SELECT * FROM utilisateurs WHERE id=? AND nom_utilisateur=?',[1,'admin'])->fetch();
    // Ne jamais interpréter un ancien compte multi-utilisateur comme un admin 2.1.
    if (!$u || array_key_exists('role',$u)) return false;
    $now=time();
    if (random_int(1,100)===1) sql('DELETE FROM tentatives_connexion WHERE debut<? AND bloque_jusqua<?',[$now-86400,$now]);
    $keys=[hash('sha256','gestock:admin'),hash('sha256','adresse:'.($_SERVER['REMOTE_ADDR']??'locale'))];
    sort($keys);
    return transaction(static function() use ($keys,$now,$name,$password,$u) {
        $locked=[];
        foreach ($keys as $key) {
            sql('INSERT INTO tentatives_connexion (cle,debut) VALUES (?,?) ON DUPLICATE KEY UPDATE cle=VALUES(cle)',[$key,$now]);
            $r=sql('SELECT * FROM tentatives_connexion WHERE cle=? FOR UPDATE',[$key])->fetch();
            $locked[]=$r;
        }
        foreach ($locked as $r) if ((int)$r['bloque_jusqua']>$now) return false;
        $valid=strlen($password)<=72 && !str_contains($password,"\0") && password_verify($password,$u['mot_de_passe_hash']);
        if ($valid && hash_equals($u['nom_utilisateur'],$name)) {
            foreach ($keys as $key) sql('DELETE FROM tentatives_connexion WHERE cle=?',[$key]);
            return $u;
        }
        foreach ($locked as $r) {
            $reset=$now-(int)$r['debut']>=LOGIN_BLOCK;
            $n=($reset?0:(int)$r['echecs'])+1;
            sql('UPDATE tentatives_connexion SET echecs=?,debut=?,bloque_jusqua=? WHERE cle=?',[$n,$reset?$now:$r['debut'],$n>=5?$now+LOGIN_BLOCK:0,$r['cle']]);
        }
        return false;
    });
}
$me=current_admin(!defined('GESTOCK_PASSIVE_CHECK') || !GESTOCK_PASSIVE_CHECK);
