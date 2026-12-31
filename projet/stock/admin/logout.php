<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth.php';
require_admin(true);
if (!is_post()) { http_response_code(405); header('Allow: POST'); exit('Méthode non autorisée.'); }
check_csrf();
end_session();
go('index.php');
