<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
if(defined('GESTOCK_ENTREE')): ?>
</main><footer class="entry-footer"><span>Gestock <b>·</b> Gestion des fournitures</span><span class="footer-version">Version 4.1</span></footer>
<?php else: ?>
<footer class="footline"><span><i class="bi bi-box-seam"></i>Gestion des stocks de fournitures</span><span>Gestock / Version 4.1</span></footer></main></div>
<?php if(admin()): ?><dialog id="remove-dialog" class="modal-stock"><h2>Confirmer la suppression</h2><p id="remove-description"></p><form method="post" action="<?=h(url('delete.php'))?>"><?=csrf_field()?><input type="hidden" name="type"><input type="hidden" name="id"><input type="hidden" name="version"><input type="hidden" name="confirmation" value="supprimer"><div class="form-actions"><button class="btn btn-white" type="button" data-dismiss>Annuler</button><button class="btn btn-danger" type="submit">Supprimer définitivement</button></div></form></dialog><?php endif; ?>
<?php endif; ?>
<dialog class="modal-stock" id="help-dialog"><div class="help-heading"><h2>Aide à la connexion</h2><button type="button" data-dismiss aria-label="Fermer">×</button></div><p>Utilisez le nom d’utilisateur et le mot de passe communiqués par votre administrateur. Les chiffres et les zéros initiaux font partie de vos identifiants.</p><p>Après cinq échecs, attendez quinze minutes avant de réessayer. Si vous avez oublié votre mot de passe, demandez à votre administrateur de le renouveler.</p><button type="button" class="btn btn-main" data-dismiss>Compris</button></dialog>
<?php foreach (['assets/bootstrap/js/bootstrap.bundle.min.js','assets/js/charts.js','assets/js/app.js'] as $script) {
    echo '<script src="' . h(url($script)) . '" defer></scr' . 'ipt>';
} ?>
</body></html>