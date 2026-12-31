<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin();allow('GET');
$accounts=(int)sql('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
$events=(int)sql('SELECT COUNT(*) FROM journal')->fetchColumn();
$title='Administration';$active='manage';require dirname(__DIR__).'/header.php';
intro($title,'Gérez les comptes et consultez la traçabilité des opérations.','Espace administrateur');
?>
<div class="form-grid"><a class="panel panel-pad" href="<?=h(url('admin/utilisateurs.php'))?>"><h2 class="section-name"><i class="bi bi-people"></i>Utilisateurs</h2><p class="muted"><?=h(fmt($accounts))?> compte(s) enregistré(s).</p><div class="rule"></div><span class="text-link">Gérer les comptes <i class="bi bi-arrow-right"></i></span></a><a class="panel panel-pad" href="<?=h(url('admin/journal.php'))?>"><h2 class="section-name"><i class="bi bi-clipboard-data"></i>Journal d’activité</h2><p class="muted"><?=h(fmt($events))?> opération(s) consignée(s).</p><div class="rule"></div><span class="text-link">Consulter le journal <i class="bi bi-arrow-right"></i></span></a></div>
<?php require dirname(__DIR__).'/footer.php'; ?>