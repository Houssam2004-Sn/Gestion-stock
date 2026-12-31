<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
$title=$title??'Tableau de bord'; $active=$active??''; $entry=defined('GESTOCK_ENTREE');
$brand='<span class="gs-mark"><svg viewBox="0 0 32 32" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="m16 3 11.5 6.3v13L16 29 4.5 22.3v-13zM4.5 9.3 16 16l11.5-6.7M16 16v13M10.3 6.2l11.5 6.5v6.6L16 22.5"/></g></svg></span>';
function nav_item(string $path,string $label,string $icon,string $key): void {
    $on=$key===$GLOBALS['active'];echo '<a class="nav-item '.($on?'active':'').'" '.($on?'aria-current="page"':'').' href="'.h(url($path)).'"><i class="bi bi-'.h($icon).'"></i>'.h($label).'</a>';
}
$monthNames=['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#143d30"><title><?=h($title)?> · Gestock</title>
<link rel="stylesheet" href="<?=h(url('assets/bootstrap/css/bootstrap.min.css'))?>"><link rel="stylesheet" href="<?=h(url('assets/bootstrap-icons/font/bootstrap-icons.min.css'))?>"><link rel="stylesheet" href="<?=h(url('assets/css/style.css'))?>"><link rel="stylesheet" href="<?=h(url('assets/css/connexion.css'))?>"></head>
<body class="<?=$entry?'entry-body':''?>"<?php if($me): ?> data-deadline="<?=(int)$_SESSION['last']+INACTIVITE+1?>" data-check-url="<?=h(url('index.php?session=verifier'))?>"<?php endif; ?>>
<?php if($entry): ?>
<header class="entry-header"><div class="entry-header-inner"><div class="entry-brand"><?=$brand?><strong>Gestock</strong><span class="entry-divider"></span><span class="brand-caption">Gestion des fournitures</span></div><span class="local-label"><i></i>Environnement local</span></div></header><main class="entry-main" id="main">
<?php else: ?>
<a class="skip" href="#main">Aller au contenu</a><aside class="sidebar" id="sidebar"><a class="wordmark" href="<?=h(url('index.php'))?>"><?=$brand?><span><strong>Gestock</strong><small>Gestion des fournitures</small></span></a><nav aria-label="Navigation principale"><div class="nav-group"><p class="nav-label">Espace de travail</p>
<?php nav_item('index.php','Tableau de bord','grid','home');nav_item('articles.php','Articles','box-seam','list');nav_item('article_form.php','Ajouter un article','plus-square','new'); ?>
</div><?php if(admin()): ?><div class="nav-divider"></div><div class="nav-group"><a class="nav-label" href="<?=h(url('admin/index.php'))?>">Administration</a><?php nav_item('admin/utilisateurs.php','Utilisateurs','people','users');nav_item('admin/journal.php','Journal','clipboard-data','log'); ?></div><?php endif; ?>
<div class="nav-divider"></div><div class="nav-group"><p class="nav-label">Préférences</p><?php nav_item('compte.php','Mon compte','person','account'); ?></div></nav><div class="side-bottom"><div class="server-panel"><span class="server-tag"><i class="live-dot"></i>Magasin central</span><p>Inventaire partagé</p></div><div class="side-person"><span class="avatar"><?=h(mb_strtoupper(mb_substr($me['nom_utilisateur'],0,2)))?></span><div><a class="person-name" href="<?=h(url('compte.php'))?>"><?=h($me['nom_utilisateur'])?></a><small class="person-role"><?=admin()?'Administrateur':'Utilisateur'?></small></div><form method="post" action="<?=h(url('logout.php'))?>" style="margin-left:auto"><?=csrf_field()?><button type="submit" class="icon-btn" style="color:#c4d9c9" aria-label="Déconnexion" title="Déconnexion"><i class="bi bi-box-arrow-right"></i></button></form></div></div></aside><button type="button" class="scrim" data-close-menu aria-label="Fermer le menu"></button>
<div class="main-shell"><header class="topbar">
  <button type="button" class="icon-btn mobile-menu" data-menu aria-label="Ouvrir le menu"><i class="bi bi-list"></i></button>
  <div class="breadcrumb-line"><a href="<?=h(url('index.php'))?>" aria-label="Accueil"><i class="bi bi-house"></i></a><span class="crumb-slash">/</span><span class="root-crumb">Espace de travail</span><span class="crumb-slash first">/</span><strong><?=h($title)?></strong></div>
  <div class="top-right"><span class="today"><i class="bi bi-calendar3"></i><?=h(date('j').' '.$monthNames[(int)date('n')-1].' '.date('Y'))?></span><span class="connected"><i class="live-dot"></i>Connecté</span></div>
</header><main class="main-content" id="main"><?php show_flash(); ?>
<?php endif; ?>