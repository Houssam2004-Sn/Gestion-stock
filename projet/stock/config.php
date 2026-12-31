<?php
declare(strict_types=1);

// Connexion à la base de données MySQL / MariaDB.
const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'gestion_stock';
const DB_USER = 'root';
const DB_PASS = '';

// Chemin de l'application et fuseau horaire du serveur.
const BASE_URL = '/stock';
const TIME_ZONE = 'Africa/Casablanca';

// Durées en secondes : inactivité de la session et blocage des connexions.
const SESSION_TIMEOUT = 1800;
const LOGIN_BLOCK = 900;
// Activer uniquement si le frontal privé termine HTTPS et interdit l'accès HTTP direct.
const FORCE_SECURE_COOKIE = false;
const MODES = ['Bon de commande', 'Marché'];

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set(TIME_ZONE);
set_exception_handler(static function (Throwable $e): void {
    error_log('[Gestock] ' . get_class($e) . ' : ' . $e->getMessage());
    http_response_code(500);
    echo 'Opération indisponible. Réessayez ou contactez votre administrateur.';
});
header('Content-Type: text/html; charset=UTF-8');
header('X-Gestock-Application: 1');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
ini_set('session.gc_maxlifetime', (string) SESSION_TIMEOUT);
// Une ancienne session multi-utilisateur ne peut pas devenir une session admin.
session_name('GESTOCK21SID');
$secure = FORCE_SECURE_COOKIE || (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
session_set_cookie_params(['lifetime'=>0, 'path'=>rtrim(BASE_URL, '/') . '/', 'secure'=>$secure, 'httponly'=>true, 'samesite'=>'Lax']);
session_start();

function db(): PDO {
    static $pdo = null;
    return $pdo ??= new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_STRINGIFY_FETCHES=>false,
    ]);
}
function sql(string $statement, array $params=[]): PDOStatement {
    $q = db()->prepare($statement);
    $q->execute($params);
    return $q;
}
function transaction(callable $work) {
    $pdo = db(); $pdo->beginTransaction();
    try { $value = $work(); $pdo->commit(); return $value; }
    catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function value(array $input, string $name, string $fallback=''): string {
    return isset($input[$name]) && is_string($input[$name]) ? $input[$name] : $fallback;
}
function url(string $page): string { return rtrim(BASE_URL, '/') . '/' . ltrim($page, '/'); }
function go(string $page): void { header('Location: '.url($page), true, 303); exit; }
function flash(string $text, bool $error=false): void { $_SESSION['flash'] = [$text, $error]; }
function show_flash(): void {
    if (isset($_SESSION['flash'])) { [$text,$error]=$_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="note no-print section-gap '.($error?'error':'').'" role="status">'.h($text).'</div>'; }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.h(csrf()).'">'; }
function check_csrf(): void {
    if (!is_post() || !hash_equals(csrf(), value($_POST,'csrf'))) { http_response_code(403); exit('Requête expirée. Rechargez la page puis réessayez.'); }
}
function valid_date(string $s): bool {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$s,$m)) return false;
    return (int)$m[1]>=1000 && checkdate((int)$m[2],(int)$m[3],(int)$m[1]);
}
function frdate(?string $s): string {
    if (!$s || !valid_date(substr($s,0,10))) return '';
    $months=['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
    return (int)substr($s,8,2).' '.$months[(int)substr($s,5,2)-1].' '.substr($s,0,4);
}
function fmt($n): string { return number_format((float)$n,0,',',' '); }
function state(array $a): string { return $a['date_sortie'] === null ? 'En stock' : 'Sorti'; }
function badge(array $a): string { return '<span class="status '.($a['date_sortie']===null?'in':'out').'">'.h(state($a)).'</span>'; }
function valid_password(string $s): bool { return mb_strlen($s)>=8 && strlen($s)<=72 && !str_contains($s,"\0") && $s !== 'Admin@1234'; }
function positive_id($v): int { return is_scalar($v) ? (int)(filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0) : 0; }
function item(int $id, bool $lock=false) { return sql('SELECT * FROM articles WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->fetch(); }
function fingerprint(array $a): string { return hash('sha256',json_encode($a,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)); }
function suggestions(string $field): array {
    if (!in_array($field,['fournisseur','beneficiaire'],true)) return [];
    return sql("SELECT DISTINCT $field FROM articles WHERE $field IS NOT NULL AND $field <> '' ORDER BY $field")->fetchAll(PDO::FETCH_COLUMN);
}
function article_filters(array $input): array {
    $f=[]; foreach (['q','statut','mode','du','au'] as $k) $f[$k]=trim(value($input,$k));
    $where=[]; $args=[]; $errors=[];
    if (mb_strlen($f['q'])>255) $errors[]='La recherche est limitée à 255 caractères.';
    if ($f['q']!=='') {
        $search='%'.strtr($f['q'],['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $where[]="(numero_article LIKE ? ESCAPE '!' OR designation LIKE ? ESCAPE '!' OR fournisseur LIKE ? ESCAPE '!' OR beneficiaire LIKE ? ESCAPE '!')";
        $args=array_fill(0,4,$search);
    }
    if ($f['statut']==='stock') $where[]='date_sortie IS NULL';
    elseif ($f['statut']==='sorti') $where[]='date_sortie IS NOT NULL';
    elseif ($f['statut']!=='') $errors[]='Statut invalide.';
    if ($f['mode']!=='') {
        if (!in_array($f['mode'],MODES,true)) $errors[]='Mode d’acquisition invalide.';
        $where[]='mode_acquisition=?'; $args[]=$f['mode'];
    }
    foreach (['du'=>'>=','au'=>'<='] as $k=>$op) if ($f[$k]!=='') {
        if (!valid_date($f[$k])) $errors[]='La plage de dates est invalide.';
        $where[]="date_entree $op ?"; $args[]=$f[$k];
    }
    if ($f['du']!=='' && $f['au']!=='' && $f['du']>$f['au']) $errors[]='La date de fin doit suivre la date de début.';
    if ($errors) $where[]='1=0';
    return [$where?' WHERE '.implode(' AND ',$where):'', $args, $f, $errors];
}
function errors_html(array $errors): void {
    if ($errors) echo '<div class="note error section-gap" role="alert">'.implode('<br>',array_map('h',$errors)).'</div>';
}
function input_field(string $label,string $name,$val='',string $type='text',string $attrs=''): void {
    // $attrs est une constante de la vue, jamais une valeur de la requête.
    echo '<label class="field"><span>'.h($label).'</span><input class="control" type="'.h($type).'" name="'.h($name).'" value="'.h($val).'" '.$attrs.'></label>';
}
function intro(string $title,string $description,string $section,string $actions=''): void {
    echo '<div class="page-intro"><div><div class="eyebrow">'.h($section).'</div><h1>'.h($title).'</h1><p>'.h($description).'</p></div><div class="btn-row">'.$actions.'</div></div>';
}
function add_button(): string { return '<a class="btn btn-main" href="'.h(url('article_form.php')).'"><i class="bi bi-plus-lg"></i>Ajouter un article</a>'; }
function empty_inventory(bool $allowAdd=true): void {
    echo '<div class="inventory-empty"><img alt="" width="88" height="61" src="'.h(url('assets/img/inventaire-vide.svg')).'"><h3>Aucun article pour le moment</h3><p>'.($allowAdd?'Ajoutez votre première fourniture pour commencer.':'Vos prochaines entrées apparaîtront ici.').'</p>'.($allowAdd?add_button():'').'</div>';
}
function welcome_inventory(): void {
    echo '<section class="welcome-band"><div class="welcome-copy"><span class="overline">Premiers pas</span><h2>Bienvenue dans votre inventaire</h2><p>Enregistrez votre premier article pour commencer le suivi de vos fournitures.</p>'.add_button().'</div><div class="welcome-art"><img src="'.h(url('assets/img/entrepot.svg')).'" alt=""></div></section>';
}
function pagination(int $count,int $page,string $target,array $filters=[]): void {
    $end=max(1,(int)ceil($count/20));
    echo '<div class="pagination-row"><span>'.($count?h(fmt(($page-1)*20+1)).' à '.h(fmt(min($page*20,$count))).' sur '.h(fmt($count)):'0 résultat').'</span><nav class="pages" aria-label="Pagination">';
    $numbers=array_unique([1,max(1,$page-1),$page,min($end,$page+1),$end]); sort($numbers); $last=0;
    foreach ($numbers as $n) { if ($n>$last+1) echo '<span>…</span>'; $last=$n;
        echo '<a class="page-btn '.($n===$page?'current':'').'" href="'.h(url($target.'?'.http_build_query(array_merge($filters,['page'=>$n])))).'" aria-label="Page '.(int)$n.'">'.(int)$n.'</a>';
    } echo '</nav></div>';
}
