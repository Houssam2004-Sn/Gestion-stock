<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
$title=$title??'Tableau de bord'; $active=$active??''; $public=$public??false;
function nav_link(string $page,string $text,string $icon,string $key): void {
    $current=$GLOBALS['active']===$key;
    echo '<a class="nav-item '.($current?'active':'').'" '.($current?'aria-current="page"':'').' href="'.h(url($page)).'"><i class="bi bi-'.h($icon).'"></i>'.h($text).'</a>';
}
$logo='<span class="logo-icon"><svg viewBox="0 0 32 32" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="m16 4 10.7 5.8v12.4L16 28 5.3 22.2V9.8zM5.3 9.8 16 16l10.7-6.2M16 16v12M10.5 7l10.6 6.1v6.1l-5.1 3"/></g></svg></span>';
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> | Gestock</title>
<link rel="stylesheet" href="<?= h(url('assets/bootstrap/css/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= h(url('assets/bootstrap-icons/font/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
</head><body<?php if(!$public && $me): ?> data-session-check="<?= h(url('index.php?session=verifier')) ?>" data-session-duration="<?= h(max(1,(int)$_SESSION['last']+SESSION_TIMEOUT-time()+1)) ?>"<?php endif; ?>>
<?php if ($public): ?>
<main class="auth-page"><div class="auth-box"><div class="auth-logo"><?= $logo ?>Gestock</div>
<?php else: ?>
<a href="#main" class="skip">Aller au contenu</a>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale"><a class="wordmark" href="<?= h(url('index.php')) ?>"><?= $logo ?><span><strong>Gestock</strong><small>Gestion des fournitures</small></span></a>
<nav><div class="nav-group"><p class="nav-label">Espace de travail</p>
<?php nav_link('index.php','Tableau de bord','grid','dashboard'); nav_link('articles.php','Articles','box-seam','articles'); nav_link('article_form.php','Ajouter un article','plus-square','new'); ?>
</div>
<?php if (is_admin()): ?><div class="nav-divider"></div><div class="nav-group"><a class="nav-label" style="display:block" href="<?= h(url('admin/index.php')) ?>">Administration</a>
<?php nav_link('admin/compte.php','Mon compte','person','account'); nav_link('admin/journal.php','Journal d’activité','clipboard-data','journal'); ?></div><?php endif; ?></nav>
<div class="side-bottom"><div class="server-panel"><span class="server-tag"><i class="live-dot"></i>Inventaire partagé</span><p>Base de données locale</p></div>
<?php if($me): ?><div class="side-person"><span class="avatar">AD</span><div><a class="person-name" href="<?= h(url('admin/compte.php')) ?>"><?= h($me['nom_utilisateur']) ?></a><form method="post" action="<?= h(url('admin/logout.php')) ?>"><?= csrf_field() ?><button class="person-role" type="submit"><i class="bi bi-box-arrow-right"></i> Déconnexion</button></form></div></div>
<?php else: ?><div class="side-person"><span class="avatar"><i class="bi bi-box-seam"></i></span><div><strong class="person-name">Espace public</strong><small class="person-role">Accès sans compte</small></div></div><?php endif; ?></div>
</aside><button class="scrim" data-close-menu aria-label="Fermer le menu"></button>
<div class="main-shell"><header class="topbar"><button class="icon-btn mobile-menu" type="button" data-menu aria-label="Ouvrir le menu"><i class="bi bi-list"></i></button><div class="breadcrumb-line"><a href="<?= h(url('index.php')) ?>" aria-label="Accueil"><i class="bi bi-house"></i></a><span class="crumb-slash first">/</span><span class="root-crumb">Espace de travail</span><span class="crumb-slash">/</span><strong><?= h($title) ?></strong></div><div class="top-right"><span class="today"><i class="bi bi-calendar3"></i><?= h(frdate(date('Y-m-d'))) ?></span><i class="top-split"></i><span class="connected"><i class="live-dot"></i><?= $me?'Session administrateur':'Accès public' ?></span></div></header>
<main id="main" class="main-content" tabindex="-1"><?php show_flash(); ?>
<?php endif; ?>
