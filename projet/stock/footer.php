<?php
declare(strict_types=1);
require_once __DIR__.'/auth.php';
if ($public??false): ?>
</div></main>
<?php else: ?>
<footer class="footline"><span><i class="bi bi-box-seam"></i>Gestion des stocks de fournitures</span><span>Gestock / Version 2.1</span></footer></main></div>
<?php endif;
foreach (['assets/bootstrap/js/bootstrap.bundle.min.js','assets/js/charts.js','assets/js/app.js'] as $file) {
    echo '<script src="'.h(url($file)).'"></scr'.'ipt>';
}
?>
</body></html>
