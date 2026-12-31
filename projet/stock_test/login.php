<?php
declare(strict_types=1);
define('GESTOCK_ENTREE',true);
require_once __DIR__.'/auth.php';
allow('GET','POST');
if(is_post())check_csrf();
if($me)go('index.php');
$name='';$messages=[];
if(is_post()){
    $name=val($_POST,'nom');$u=authenticate($name,raw($_POST,'mot_de_passe'));
    if($u){
        if(!session_regenerate_id(true))throw new RuntimeException('Renouvellement de session impossible');
        $_SESSION=['uid'=>(int)$u['id'],'last'=>time(),'empreinte'=>user_stamp($u),'csrf'=>bin2hex(random_bytes(32))];
        go('index.php');
    }
    $messages[]='Connexion impossible. Vérifiez vos identifiants ou réessayez dans 15 minutes.';
}
$title='Connexion';require __DIR__.'/header.php';
?>
<section class="entry-shell" aria-label="Connexion à Gestock">
<div class="entry-visual"><div class="visual-copy"><div class="visual-kicker"><span></span>GESTION DES STOCKS</div><h1>Votre inventaire,<br><em>en toute clarté.</em></h1><p>Un espace unique pour gérer vos fournitures<br class="wide-only"> et suivre chaque mouvement de stock.</p></div><div class="warehouse-scene"><div class="iso-grid"></div><img src="<?=h(url('assets/img/entrepot.svg'))?>" alt="Entrepôt de fournitures et palettes de stockage" class="scene-art"><span class="scene-plus p1">+</span><span class="scene-plus p2">+</span></div><div class="visual-footer"><i class="bi bi-box-seam"></i><span>GESTOCK</span><i class="short-rule"></i><span>INVENTAIRE & SUIVI</span></div></div>
<div class="entry-form-pane"><div class="entry-lock"><i class="bi bi-shield-lock"></i></div><div class="form-eyebrow">ESPACE DE TRAVAIL</div><h2>Connexion</h2><p class="entry-lead">Identifiez-vous pour accéder à votre espace.</p>
<?php if(isset($_GET['expire'])): ?><p class="note section-gap">Votre session a expiré. Veuillez vous reconnecter.</p><?php endif;errors($messages); ?>
<form method="post" action="<?=h(url('login.php'))?>" class="entry-form"><?=csrf_field()?><label for="nom">Nom d’utilisateur</label><div class="input-wrap"><i class="bi bi-person"></i><input id="nom" name="nom" type="text" value="<?=h($name)?>" placeholder="Votre nom d’utilisateur" required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false"></div>
<label for="mot_de_passe">Mot de passe</label><div class="input-wrap"><i class="bi bi-lock"></i><input id="mot_de_passe" name="mot_de_passe" type="password" placeholder="Votre mot de passe" required maxlength="72" autocomplete="current-password"><button type="button" class="password-toggle" data-password="mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button></div><button class="entry-submit" type="submit">Se connecter <span aria-hidden="true">→</span></button></form>
<div class="entry-help"><i class="bi bi-question-circle"></i><button type="button" data-help>Besoin d’aide pour vous connecter ?</button></div></div></section>
<?php require __DIR__.'/footer.php'; ?>