<?php
declare(strict_types=1);
// Outil de distribution en ligne de commande. Ne charge aucune page métier.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(PHP_VERSION_ID<80000){fwrite(STDERR,"PHP 8 est requis.\n");exit(1);}
$root=dirname(__DIR__);
$paths=['config.php','auth.php','header.php','footer.php','login.php','logout.php','index.php','articles.php','article_form.php','article_view.php','sortie.php','bon_sortie.php','delete.php','export.php','compte.php','setup_users.php','admin/index.php','admin/utilisateurs.php','admin/journal.php','schema.sql','.htaccess','assets/css/style.css','assets/css/connexion.css','assets/js/app.js','assets/js/charts.js','assets/img/entrepot.svg','LISEZ-MOI.md','outils/installer_assets.ps1','outils/verifier_livraison.php','migration_v3_v4.sql'];
$sources=[];$failures=[];$phpCount=0;
foreach($paths as $path){
    $text=@file_get_contents($root.'/'.$path);
    if($text===false||trim($text)===''){$failures[]=$path.' : absent ou vide.';continue;}
    if(!preg_match('//u',$text)){$failures[]=$path.' : encodage UTF-8 attendu.';continue;}
    if(str_ends_with($path,'.php')){
        $phpCount++;
        if(!str_starts_with($text,'<?php'))$failures[]=$path.' : ouverture PHP sans BOM attendue.';
        try{token_get_all($text,TOKEN_PARSE);}catch(ParseError $e){$failures[]=$path.' : '.$e->getMessage();}
        if(!in_array($path,['config.php','auth.php','outils/verifier_livraison.php'],true)&&!str_contains($text,"'/auth.php'"))$failures[]=$path.' : inclusion partagée absente.';
        if(str_starts_with($path,'admin/')&&!str_contains($text,'require_admin();'))$failures[]=$path.' : garde de rôle absente.';
        if(preg_match('/\bpage\s*\(/',$text))$failures[]=$path.' : ancien mécanisme de page détecté.';
    }
    $sources[$path]=$text;
}
if(!str_contains($sources['config.php']??'',"'Africa/Casablanca'"))$failures[]='Fuseau horaire attendu : Africa/Casablanca.';
if(preg_match('/^\s*(INSERT|REPLACE|UPDATE|DELETE|DROP|TRUNCATE)\b/im',$sources['schema.sql']??''))$failures[]='Le schéma neuf doit contenir uniquement la création des structures.';
$html=is_file($root.'/index.html')?file_get_contents($root.'/index.html'):null;
if(is_string($html)){
    preg_match_all('~<script type="text/plain" data-path="([^"]+\.php)">([\s\S]*?)</script>~',$html,$embedded,PREG_SET_ORDER);
    foreach($embedded as $file){try{token_get_all(ltrim($file[2]),TOKEN_PARSE);}catch(ParseError $e){$failures[]=$file[1].' : syntaxe de la copie intégrée : '.$e->getMessage();}}
}
if($failures){fwrite(STDERR,implode("\n",$failures)."\n");exit(1);}
printf("%d fichiers complets ; %d fichiers PHP analysés. Aucun accès à MySQL.\n",count($sources),$phpCount);
if(!isset($argv[1])){echo "Pour créer un lecteur autonome : préciser un chemin HTML de destination hors de htdocs.\n";exit;}
$destination=$argv[1];$parent=realpath(dirname($destination));
if($parent===false||strtolower(pathinfo($destination,PATHINFO_EXTENSION))!=='html'||file_exists($destination)){
    fwrite(STDERR,"Précisez un nouveau fichier .html dans un dossier existant, hors de htdocs.\n");exit(1);
}
$folder=strtolower(str_replace('\\','/',$parent).'/');
if(str_contains($folder,'/htdocs/')||str_starts_with($folder,strtolower(str_replace('\\','/',$root)).'/')){
    fwrite(STDERR,"La documentation contenant les sources ne doit pas être publiée.\n");exit(1);
}
if(!str_contains($sources['config.php'],"const DB_PASS = '';")){
    fwrite(STDERR,"Utilisez la livraison d'origine, sans identifiants MySQL personnalisés.\n");exit(1);
}
if(!is_string($html)){fwrite(STDERR,"Utilisez le dossier de livraison contenant le lecteur index.html pour cette option.\n");exit(1);}
$json=json_encode($sources,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE);
$html=preg_replace_callback('~^(<script id="source-bundle" type="application/json">).*?(</scr'.'ipt>)$~ms',static fn($m)=>$m[1].$json.$m[2],$html,1,$count);
if($count!==1){fwrite(STDERR,"Zone des sources introuvable.\n");exit(1);}
$html=str_replace('src="assets/img/entrepot.svg"','src="data:image/svg+xml;base64,'.base64_encode($sources['assets/img/entrepot.svg']).'"',$html);
$html=preg_replace('~^<script src="https://[^"]+"(?: async)?></scr'.'ipt>$~m','',$html);
$handle=fopen($destination,'xb');
if(!$handle){fwrite(STDERR,"Fichier de destination inaccessible.\n");exit(1);}
$written=fwrite($handle,$html);fclose($handle);
if($written!==strlen($html)){unlink($destination);fwrite(STDERR,"Écriture incomplète.\n");exit(1);}
echo "Lecteur autonome créé : $destination\n";