<?php
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'gestion_stock_test';
const DB_USER = 'root';
const DB_PASS = '';
const BASE_URL = '/stock_test';
const FUSEAU_HORAIRE = 'Africa/Casablanca';
const FORCE_SECURE_COOKIE = false;
const INACTIVITE = 1800;
const BLOCAGE = 900;
date_default_timezone_set(FUSEAU_HORAIRE);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
set_exception_handler(static function (Throwable $e): void {
    error_log('[Gestock] ' . $e->getMessage());
    http_response_code(500);
    exit('Opération indisponible. Vérifiez la configuration du serveur ou contactez votre administrateur.');
});
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.gc_maxlifetime', (string) INACTIVITE);
session_name('GESTOCK4SID');
$https = FORCE_SECURE_COOKIE || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
session_set_cookie_params(['lifetime'=>0, 'path'=>rtrim(BASE_URL,'/').'/', 'httponly'=>true, 'samesite'=>'Lax', 'secure'=>$https]);
session_start();

function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_STRINGIFY_FETCHES=>false,
    ]);
    // Même date locale pour PHP et MySQL, sans tables de fuseaux MySQL à importer.
    $pdo->prepare('SET SESSION time_zone = ?')->execute([date('P')]);
    return $pdo;
}
function sql(string $query, array $params=[]): PDOStatement { $s=db()->prepare($query); $s->execute($params); return $s; }
function transaction(callable $fn) {
    $pdo=db(); $pdo->beginTransaction();
    try { $result=$fn(); $pdo->commit(); return $result; }
    catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function h($v): string { return htmlspecialchars((string)($v??''), ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $file): string { return rtrim(BASE_URL,'/').'/'.ltrim($file,'/'); }
function go(string $file): void { header('Location: '.url($file), true, 303); exit; }
function raw(array $a,string $key): string { return isset($a[$key]) && is_string($a[$key]) ? $a[$key] : ''; }
function val(array $a,string $key): string { return trim(raw($a,$key)); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD']??'GET')==='POST'; }
function allow(string ...$methods): void { if(!in_array($_SERVER['REQUEST_METHOD']??'GET',$methods,true)){http_response_code(405);header('Allow: '.implode(', ',$methods));exit('Méthode non autorisée.');} }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.h(csrf()).'">'; }
function check_csrf(): void { allow('POST'); if(!hash_equals(csrf(),raw($_POST,'csrf'))){http_response_code(403);exit('Formulaire expiré. Rechargez la page puis réessayez.');} }
function flash(string $message,bool $error=false): void { $_SESSION['notice']=[$message,$error]; }
function show_flash(): void { if(isset($_SESSION['notice'])){[$msg,$bad]=$_SESSION['notice'];unset($_SESSION['notice']);echo '<p class="note no-print section-gap '.($bad?'error':'').'" role="status">'.h($msg).'</p>';} }
function errors(array $messages): void { if($messages)echo '<div role="alert" class="note error section-gap">'.implode('<br>',array_map('h',$messages)).'</div>'; }
function ident(array $a,string $key='id',bool $optional=false): int {
    $s=$a[$key]??($optional?'0':''); if($optional && $s==='0')return 0;
    if(!is_string($s)||!preg_match('/^[1-9][0-9]{0,9}$/D',$s)||(float)$s>2147483647){http_response_code(400);exit('Référence invalide.');}return (int)$s;
}
function quantity(string $s,int $min=0): bool { return preg_match('/^[0-9]+$/D',$s)===1 && (float)$s<=2147483647 && (int)$s>=$min; }
function valid_date(string $s): bool { return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$s,$m)===1 && (int)$m[1]>=1000 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]); }
function frdate(?string $s): string { return $s && valid_date(substr($s,0,10))?substr($s,8,2).'/'.substr($s,5,2).'/'.substr($s,0,4):'Non renseignée'; }
function fmt($n): string { return number_format((float)$n,0,',',' '); }
function stamp(array $row): string { unset($row['auteur']);ksort($row);foreach($row as &$v)if($v!==null)$v=(string)$v;unset($v);return hash('sha256',json_encode($row,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)); }
function assert_version(array $row): void { if(!hash_equals(stamp($row),raw($_POST,'version')))throw new DomainException('La fiche a changé. Rechargez-la avant de recommencer.'); }
function stock_from(): string { return ' FROM articles a LEFT JOIN (SELECT article_id,SUM(quantite) AS livre FROM sorties GROUP BY article_id) t ON t.article_id=a.id '; }
function stock_select(): string { return 'SELECT a.*,COALESCE(t.livre,0) AS sorti,a.quantite-COALESCE(t.livre,0) AS reste'.stock_from(); }
function stock_item(int $id): array { $a=sql(stock_select().' WHERE a.id=?',[$id])->fetch();if(!$a){flash('Article introuvable.',true);go('articles.php');}return $a; }
function locked_stock(int $id): array {
    // Tous les écrivains prennent d'abord le verrou parent, puis les mouvements.
    $a=sql('SELECT * FROM articles WHERE id=? FOR UPDATE',[$id])->fetch();
    if(!$a)throw new DomainException('Cet article n’existe plus.');
    $rows=sql('SELECT * FROM sorties WHERE article_id=? ORDER BY id FOR UPDATE',[$id])->fetchAll();
    $sum=(int)array_sum(array_column($rows,'quantite'));
    $a['sorti']=$sum;$a['reste']=(int)$a['quantite']-$sum;
    return [$a,$rows,$sum,$a['reste']];
}
function receipt_ref(array $s): string { return 'BS-'.substr($s['date_sortie'],0,4).'-'.str_pad((string)$s['id'],4,'0',STR_PAD_LEFT); }
function group_sql(): string { return "CASE WHEN LOWER(TRIM(a.mode_acquisition)) LIKE 'bon%' THEN 'Bon' WHEN LOWER(TRIM(a.mode_acquisition)) LIKE 'marché%' THEN 'Marché' ELSE 'Autre' END"; }
function filters(array $input,bool $onExits=false): array {
    $f=[];foreach(['q','statut','mode','groupe','du','au'] as $k)$f[$k]=val($input,$k);
    $w=[];$p=[];$err=[];
    if(mb_strlen($f['q'])>255||mb_strlen($f['mode'])>150)$err[]='Critère de recherche trop long.';
    $like=static fn($s)=>'%'.strtr($s,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    if($f['q']!==''){
        $benef=$onExits?"s.beneficiaire LIKE ? ESCAPE '!'":"EXISTS(SELECT 1 FROM sorties x WHERE x.article_id=a.id AND x.beneficiaire LIKE ? ESCAPE '!')";
        $w[]="(a.numero_article LIKE ? ESCAPE '!' OR a.designation LIKE ? ESCAPE '!' OR a.fournisseur LIKE ? ESCAPE '!' OR a.mode_acquisition LIKE ? ESCAPE '!' OR $benef)";
        $p=array_fill(0,5,$like($f['q']));
    }
    if($f['statut']==='stock')$w[]='a.quantite>COALESCE(t.livre,0)';
    elseif($f['statut']==='epuise')$w[]='a.quantite=COALESCE(t.livre,0)';
    elseif($f['statut']!=='')$err[]='Statut inconnu.';
    if($f['groupe']!==''){if(!in_array($f['groupe'],['Bon','Marché','Autre'],true))$err[]='Catégorie inconnue.';$w[]=group_sql().'=?';$p[]=$f['groupe'];}
    if($f['mode']!==''){$w[]="a.mode_acquisition LIKE ? ESCAPE '!'";$p[]=$like($f['mode']);}
    foreach(['du'=>'>=','au'=>'<='] as $k=>$op)if($f[$k]!==''){if(!valid_date($f[$k]))$err[]='Date de filtre invalide.';$w[]='a.date_entree '.$op.' ?';$p[]=$f[$k];}
    if($f['du']!==''&&$f['au']!==''&&$f['du']>$f['au'])$err[]='La date de fin doit suivre la date de début.';
    if($err)$w[]='1=0';return [$w?' WHERE '.implode(' AND ',$w):'',$p,$f,$err];
}
function page_number(int $count): int { $n=filter_var(raw($_GET,'page'),FILTER_VALIDATE_INT);return max(1,min((int)$n,max(1,(int)ceil($count/20)))); }
function pagination(int $count,int $page,string $file,array $f=[]): void {
    $end=max(1,(int)ceil($count/20));echo '<div class="pagination-row"><span>'.h($count?fmt(($page-1)*20+1).' à '.fmt(min($page*20,$count)).' sur '.fmt($count):'0 résultat').'</span><nav class="pages" aria-label="Pagination">';
    $last=0;foreach(array_unique([1,max(1,$page-1),$page,min($end,$page+1),$end]) as $n){if($n>$last+1)echo '<span>…</span>';$last=$n;echo '<a class="page-btn '.($n===$page?'current':'').'" href="'.h(url($file.'?'.http_build_query(array_merge($f,['page'=>$n])))).'">'.(int)$n.'</a>';}echo '</nav></div>';
}
function field(string $title,string $name,$v='',string $type='text',string $attrs=''): void { echo '<label class="field"><span>'.h($title).'</span><input class="control" name="'.h($name).'" type="'.h($type).'" value="'.h($v).'" '.$attrs.'></label>'; }
function intro(string $title,string $sub,string $section,string $buttons=''): void { echo '<div class="page-intro"><div><div class="eyebrow">'.h($section).'</div><h1>'.h($title).'</h1><p>'.h($sub).'</p></div><div class="btn-row">'.$buttons.'</div></div>'; }
function button(string $file,string $label,string $icon,string $css='btn-white'): string { return '<a class="btn '.h($css).'" href="'.h(url($file)).'"><i class="bi bi-'.h($icon).'" aria-hidden="true"></i>'.h($label).'</a>'; }
function badge(int $reste): string { return '<span class="status '.($reste>0?'in':'out').'">'.($reste>0?'En stock':'Épuisé').'</span>'; }
function remove_button(string $kind,int $id,string $version,string $label): void { echo '<button type="button" class="icon-btn danger-text" data-remove="'.h($kind).'" data-id="'.$id.'" data-version="'.h($version).'" data-label="'.h($label).'" title="Supprimer" aria-label="Supprimer '.h($label).'"><i class="bi bi-trash"></i></button>'; }