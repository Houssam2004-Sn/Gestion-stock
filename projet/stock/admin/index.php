<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin();
$title='Administration'; $active='admin'; require dirname(__DIR__).'/header.php';
intro($title,'Gérez votre compte et consultez l’historique de l’inventaire.','Espace privé');
?>
<div class="form-grid"><a href="<?= h(url('admin/compte.php')) ?>" class="panel admin-launch"><i class="bi bi-key"></i><h2>Mon compte</h2><p>Changer le mot de passe de l’administrateur.</p><span class="text-link">Gérer mon compte</span></a><a href="<?= h(url('admin/journal.php')) ?>" class="panel admin-launch"><i class="bi bi-clipboard-data"></i><h2>Journal d’activité</h2><p>Consulter les ajouts, modifications, suppressions et sorties.</p><span class="text-link">Consulter le journal</span></a></div>
<?php require dirname(__DIR__).'/footer.php'; ?>
